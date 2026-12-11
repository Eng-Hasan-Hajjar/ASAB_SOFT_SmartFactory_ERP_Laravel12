<?php

namespace Tests;

use App\Models\Employee;
use App\Models\Membership;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Tenant;
use App\Models\User;
use App\Services\TenantProvisioner;
use App\Tenancy\TenantContext;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Str;

abstract class TestCase extends BaseTestCase
{
    /** Provision a complete factory (roles + owner) like production does. */
    protected function createFactory(array $attributes = [], ?User $owner = null): Tenant
    {
        $owner ??= User::factory()->create();
        $suffix = Str::lower(Str::random(5));

        return app(TenantProvisioner::class)->provision(array_merge([
            'name_ar' => 'مصنع '.$suffix,
            'name_en' => 'Factory '.$suffix,
            'industry' => 'metal',
        ], $attributes), $owner);
    }

    protected function ownerOf(Tenant $tenant): User
    {
        return $tenant->memberships()->where('is_owner', true)->firstOrFail()->user;
    }

    /** Create a user who is an active member of $tenant with the given role key. */
    protected function memberOf(Tenant $tenant, string $roleKey = 'viewer', array $userAttributes = [], string $status = Membership::STATUS_ACTIVE): User
    {
        $user = User::factory()->create($userAttributes);

        $this->inTenant($tenant, function () use ($user, $roleKey, $status) {
            $membership = Membership::create(['user_id' => $user->id, 'status' => $status, 'joined_at' => now()]);
            $membership->syncRoles([Role::query()->where('key', $roleKey)->value('id')]);
        });

        return $user;
    }

    protected function membershipOf(Tenant $tenant, User $user): Membership
    {
        return Membership::withoutTenancy()->where('tenant_id', $tenant->id)->where('user_id', $user->id)->firstOrFail();
    }

    protected function inTenant(?Tenant $tenant, \Closure $callback): mixed
    {
        return app(TenantContext::class)->run($tenant, $callback);
    }

    protected function roleOf(Tenant $tenant, string $key): Role
    {
        return Role::withoutTenancy()->where('tenant_id', $tenant->id)->where('key', $key)->firstOrFail();
    }

    /**
     * Phase 02: a member holding EXACTLY the given permissions (custom role).
     *
     * @param  list<string>  $permissions
     */
    protected function memberWith(Tenant $tenant, array $permissions, array $userAttributes = []): User
    {
        $user = User::factory()->create($userAttributes);

        $this->inTenant($tenant, function () use ($user, $permissions) {
            $role = Role::create(['key' => 'r_'.Str::lower(Str::random(8)), 'name_ar' => 'دور', 'name_en' => 'Role']);
            $role->permissions()->sync(Permission::query()->whereIn('key', $permissions)->pluck('id')->all());
            $membership = Membership::create(['user_id' => $user->id, 'status' => Membership::STATUS_ACTIVE, 'joined_at' => now()]);
            $membership->syncRoles([$role->id]);
        });

        return $user;
    }

    /** Phase 02: create an employee in a factory (optionally linked to a user). */
    protected function employeeIn(Tenant $tenant, array $attributes = [], ?User $user = null): Employee
    {
        return $this->inTenant($tenant, function () use ($attributes, $user) {
            $employee = Employee::create(array_merge([
                'employee_no' => 'E-'.Str::upper(Str::random(6)), 'name_ar' => 'موظف '.Str::random(4), 'name_en' => 'Employee', 'status' => 'active',
            ], $attributes));
            if ($user) {
                $employee->forceFill(['user_id' => $user->id])->save();
            }

            return $employee;
        });
    }

    protected function factoryUrl(Tenant $tenant, string $path = ''): string
    {
        return '/f/'.$tenant->slug.($path !== '' ? '/'.ltrim($path, '/') : '');
    }
}
