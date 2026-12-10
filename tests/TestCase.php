<?php

namespace Tests;

use App\Models\Membership;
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

    protected function factoryUrl(Tenant $tenant, string $path = ''): string
    {
        return '/f/'.$tenant->slug.($path !== '' ? '/'.ltrim($path, '/') : '');
    }
}
