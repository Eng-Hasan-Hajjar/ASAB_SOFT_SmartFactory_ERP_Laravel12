<?php

namespace App\Policies;

use App\Models\Tenant;
use App\Models\User;

/** Platform-level (ASAB SOFT operator) management of factories. */
class TenantPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isPlatformAdmin();
    }

    public function create(User $user): bool
    {
        return $user->isPlatformAdmin();
    }

    public function update(User $user, Tenant $tenant): bool
    {
        return $user->isPlatformAdmin();
    }

    public function suspend(User $user, Tenant $tenant): bool
    {
        return $user->isPlatformAdmin();
    }
}
