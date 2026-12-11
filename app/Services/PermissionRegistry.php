<?php

namespace App\Services;

use App\Models\Permission;

/**
 * Permission catalog backed by config('erp.permissions').
 */
class PermissionRegistry
{
    /** @return array<string, list<string>> */
    public function grouped(): array
    {
        return config('erp.permissions', []);
    }

    /** @return list<string> */
    public function all(): array
    {
        return array_values(array_merge(...array_values($this->grouped() ?: [[]])));
    }

    public function has(string $key): bool
    {
        return in_array($key, $this->all(), true);
    }

    /** Ensure the permissions table mirrors the catalog. Idempotent. */
    public function sync(): void
    {
        foreach ($this->grouped() as $group => $keys) {
            foreach ($keys as $key) {
                Permission::query()->updateOrCreate(['key' => $key], ['group' => $group]);
            }
        }

        Permission::query()->whereNotIn('key', $this->all())->delete();
    }

    /** @return list<string> */
    public function sensitive(): array
    {
        return array_values(array_intersect(config('erp.sensitive_permissions', []), $this->all()));
    }

    public function isSensitive(string $key): bool
    {
        return in_array($key, $this->sensitive(), true);
    }

    /** Permission group of a key (e.g. "employees" for "employees.view"). */
    public function groupOf(string $key): ?string
    {
        foreach ($this->grouped() as $group => $keys) {
            if (in_array($key, $keys, true)) {
                return $group;
            }
        }

        return null;
    }

    /** Licensable module that owns a permission, or null for core permissions. */
    public function moduleOf(string $key): ?string
    {
        $group = $this->groupOf($key);

        foreach (config('erp.modules', []) as $module => $definition) {
            if (in_array($group, $definition['permission_groups'] ?? [], true)) {
                return $module;
            }
        }

        return null;
    }

    /**
     * Expand a template permission list.
     * '*' = all, '*-sensitive' = all except sensitive permissions.
     *
     * @param  list<string>  $keys
     * @return list<string>
     */
    public function expand(array $keys): array
    {
        if (in_array('*', $keys, true)) {
            return $this->all();
        }

        if (in_array('*-sensitive', $keys, true)) {
            return array_values(array_diff($this->all(), $this->sensitive()));
        }

        return array_values(array_intersect($keys, $this->all()));
    }
}
