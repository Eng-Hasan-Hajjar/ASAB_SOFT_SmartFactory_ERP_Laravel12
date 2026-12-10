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

    /**
     * Expand a template permission list ('*' = all).
     *
     * @param  list<string>  $keys
     * @return list<string>
     */
    public function expand(array $keys): array
    {
        return in_array('*', $keys, true) ? $this->all() : array_values(array_intersect($keys, $this->all()));
    }
}
