<?php

namespace Tests\Feature\Phase02;

use App\Models\Permission;
use App\Models\Role;
use App\Models\Tenant;
use App\Services\RoleTemplateSynchronizer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

/** PH02-05 — upgrading existing factories must not silently grant sensitive access. */
class RoleTemplateSyncTest extends TestCase
{
    use RefreshDatabase;

    /** Simulate a factory provisioned by Phase 01 (4 roles, Phase 01 permissions only, no rollout records). */
    private function phase01Factory(): Tenant
    {
        $tenant = $this->createFactory();
        DB::table('tenant_permission_rollouts')->where('tenant_id', $tenant->id)->delete();

        $phase01 = Permission::query()->whereIn('key', RoleTemplateSynchronizer::PHASE01_KEYS)->pluck('id', 'key');
        $this->inTenant($tenant, function () use ($phase01) {
            Role::query()->whereNotIn('key', ['owner', 'admin', 'manager', 'viewer'])->get()->each->delete();
            Role::query()->where('key', 'admin')->first()->permissions()->sync($phase01->values()->all());
            Role::query()->where('key', 'manager')->first()->permissions()->sync($phase01->only(['dashboard.view', 'members.view', 'roles.view', 'settings.view', 'audit.view'])->values()->all());
            Role::query()->where('key', 'viewer')->first()->permissions()->sync($phase01->only(['dashboard.view'])->values()->all());
        });

        return $tenant;
    }

    private function perms(Tenant $tenant, string $role): array
    {
        return $this->inTenant($tenant, fn () => Role::query()->where('key', $role)->first()->permissions()->pluck('key')->sort()->values()->all());
    }

    public function test_upgrade_grants_only_non_sensitive_permissions_to_existing_roles(): void
    {
        $tenant = $this->phase01Factory();
        $this->artisan('erp:sync-role-templates')->assertSuccessful();

        $admin = $this->perms($tenant, 'admin');
        $this->assertContains('employees.view', $admin);
        $this->assertContains('correspondence.view', $admin);
        foreach (config('erp.sensitive_permissions') as $sensitive) {
            $this->assertNotContains($sensitive, $admin, $sensitive);
            $this->assertNotContains($sensitive, $this->perms($tenant, 'manager'), $sensitive);
        }
        $this->assertNotContains('employees.view', $this->perms($tenant, 'viewer'));
    }

    public function test_new_template_roles_are_created_without_members(): void
    {
        $tenant = $this->phase01Factory();
        app(RoleTemplateSynchronizer::class)->syncTenant($tenant);

        $this->inTenant($tenant, function () {
            $hr = Role::query()->where('key', 'hr_manager')->firstOrFail();
            $this->assertContains('salary.view', $hr->permissions()->pluck('key')->all());
            $this->assertSame(0, $hr->memberships()->count());
        });
    }

    public function test_sync_is_idempotent_and_never_re_adds_removed_permissions(): void
    {
        $tenant = $this->phase01Factory();
        $sync = app(RoleTemplateSynchronizer::class);
        $sync->syncTenant($tenant);
        $first = $this->perms($tenant, 'admin');

        // The factory deliberately removes a permission from its admin role.
        $this->inTenant($tenant, fn () => Role::query()->where('key', 'admin')->first()->permissions()->detach(Permission::where('key', 'employees.archive')->value('id')));

        $report = $sync->syncTenant($tenant);
        $this->assertSame([], $report['created_roles']);
        $this->assertSame([], $report['granted']);
        $this->assertNotContains('employees.archive', $this->perms($tenant, 'admin'));
        $this->assertCount(count($first) - 1, $this->perms($tenant, 'admin'));
    }

    public function test_existing_users_keep_access_and_gain_no_salary_visibility(): void
    {
        $tenant = $this->phase01Factory();
        $adminUser = $this->memberOf($tenant, 'admin');
        app(RoleTemplateSynchronizer::class)->syncTenant($tenant);
        $employee = $this->employeeIn($tenant);
        $this->inTenant($tenant, fn () => $employee->contracts()->create(['contract_no' => 'X1', 'contract_type' => 'permanent', 'start_date' => '2024-01-01', 'basic_salary' => 555444.00]));

        $this->actingAs($adminUser)->get($this->factoryUrl($tenant, 'members'))->assertOk();
        $this->actingAs($adminUser)->get($this->factoryUrl($tenant, "employees/{$employee->id}?tab=contracts"))->assertOk()->assertDontSee('555,444.00');
    }

    public function test_owner_always_has_everything(): void
    {
        $tenant = $this->phase01Factory();
        app(RoleTemplateSynchronizer::class)->syncTenant($tenant);
        $owner = $this->ownerOf($tenant);

        $this->actingAs($owner)->get($this->factoryUrl($tenant, 'contracts'))->assertOk();
        $this->inTenant($tenant, fn () => $this->assertTrue(Gate::forUser($owner)->allows('correspondence.top_secret_view')));
    }
}
