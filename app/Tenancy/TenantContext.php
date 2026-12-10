<?php

namespace App\Tenancy;

use App\Models\Membership;
use App\Models\Tenant;
use App\Models\User;
use Closure;

/**
 * Holds the factory (tenant) resolved for the current request or job.
 * Registered as a scoped singleton so it is reset between requests/jobs.
 */
class TenantContext
{
    protected ?Tenant $tenant = null;

    /** @var array<int, Membership|null> */
    protected array $memberships = [];

    public function set(?Tenant $tenant): void
    {
        $this->tenant = $tenant;
        $this->memberships = [];
    }

    public function get(): ?Tenant
    {
        return $this->tenant;
    }

    public function id(): ?int
    {
        return $this->tenant?->getKey();
    }

    public function check(): bool
    {
        return $this->tenant !== null;
    }

    public function forget(): void
    {
        $this->set(null);
    }

    /**
     * Active membership of the given user in the current tenant (memoized).
     */
    public function membershipFor(?User $user): ?Membership
    {
        if (! $user || ! $this->tenant) {
            return null;
        }

        if (! array_key_exists($user->getKey(), $this->memberships)) {
            $this->memberships[$user->getKey()] = Membership::query()
                ->withoutGlobalScope(TenantScope::class)
                ->where('tenant_id', $this->tenant->getKey())
                ->where('user_id', $user->getKey())
                ->where('status', Membership::STATUS_ACTIVE)
                ->with('roles.permissions')
                ->first();
        }

        return $this->memberships[$user->getKey()];
    }

    public function flushMembershipCache(): void
    {
        $this->memberships = [];
    }

    /**
     * Run a callback inside a tenant context, restoring the previous one after.
     *
     * @template T
     *
     * @param  Closure(): T  $callback
     * @return T
     */
    public function run(?Tenant $tenant, Closure $callback): mixed
    {
        $previous = $this->tenant;
        $this->set($tenant);

        try {
            return $callback();
        } finally {
            $this->set($previous);
        }
    }
}
