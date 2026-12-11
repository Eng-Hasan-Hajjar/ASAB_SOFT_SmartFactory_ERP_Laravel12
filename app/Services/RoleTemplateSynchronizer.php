<?php

namespace App\Services;

use App\Models\Permission;
use App\Models\Role;
use App\Models\Tenant;
use App\Tenancy\TenantContext;
use Illuminate\Support\Facades\DB;

/**
 * Keeps every factory's template roles in step with config('erp.role_templates')
 * SAFELY and IDEMPOTENTLY:
 *
 *  - Missing template roles are created (they have no members, so nobody
 *    gains access by their creation).
 *  - Existing roles only receive permissions that were never offered to this
 *    factory before (tracked in tenant_permission_rollouts), so a permission a
 *    factory deliberately removed is never re-added.
 *  - Sensitive permissions (salary, confidential correspondence, ...) are
 *    NEVER added automatically to roles that already exist.
 *  - Roles customised by the factory keep every permission they have.
 */
class RoleTemplateSynchronizer
{
    /** Permissions that existed in Phase 01 (treated as already rolled out). */
    public const PHASE01_KEYS = [
        'dashboard.view',
        'members.view', 'members.invite', 'members.update', 'members.suspend', 'members.remove',
        'roles.view', 'roles.create', 'roles.update', 'roles.delete',
        'settings.view', 'settings.update', 'audit.view',
    ];

    public function __construct(
        protected PermissionRegistry $registry,
        protected TenantContext $context,
    ) {}

    /**
     * @return array{created_roles: list<string>, granted: array<string, list<string>>}
     */
    public function syncTenant(Tenant $tenant): array
    {
        $this->registry->sync();
        $permissionIds = Permission::query()->pluck('id', 'key');
        $report = ['created_roles' => [], 'granted' => []];

        DB::transaction(function () use ($tenant, $permissionIds, &$report) {
            $rolledOut = DB::table('tenant_permission_rollouts')->where('tenant_id', $tenant->id)->pluck('permission_key')->all();
            $existingRoleCount = Role::withoutTenancy()->where('tenant_id', $tenant->id)->count();

            // A Phase 01 factory has roles but no rollout records yet.
            if ($rolledOut === [] && $existingRoleCount > 0) {
                $rolledOut = self::PHASE01_KEYS;
            }

            $this->context->run($tenant, function () use ($rolledOut, $permissionIds, &$report) {
                foreach (config('erp.role_templates') as $key => $template) {
                    $wanted = $this->registry->expand($template['permissions']);
                    $role = Role::query()->where('key', $key)->first();

                    if (! $role) {
                        $role = Role::create([
                            'key' => $key,
                            'name_ar' => $template['name_ar'],
                            'name_en' => $template['name_en'],
                            'is_system' => $template['system'],
                        ]);
                        $role->permissions()->sync($this->ids($wanted, $permissionIds));
                        $report['created_roles'][] = $key;

                        continue;
                    }

                    $new = array_diff($wanted, $rolledOut);
                    if (! $role->is_system) {
                        $new = array_diff($new, $this->registry->sensitive());
                    }

                    if ($new !== []) {
                        $role->permissions()->syncWithoutDetaching($this->ids(array_values($new), $permissionIds));
                        $report['granted'][$key] = array_values($new);
                    }
                }
            });

            $now = now();
            foreach ($this->registry->all() as $key) {
                DB::table('tenant_permission_rollouts')->insertOrIgnore([
                    'tenant_id' => $tenant->id, 'permission_key' => $key, 'rolled_out_at' => $now,
                ]);
            }
        });

        return $report;
    }

    /** @return array<string, array> */
    public function syncAll(): array
    {
        $reports = [];
        Tenant::query()->orderBy('id')->each(function (Tenant $tenant) use (&$reports) {
            $reports[$tenant->slug] = $this->syncTenant($tenant);
        });

        return $reports;
    }

    /** @param list<string> $keys */
    protected function ids(array $keys, $permissionIds): array
    {
        return collect($keys)->map(fn ($k) => $permissionIds[$k] ?? null)->filter()->values()->all();
    }
}
