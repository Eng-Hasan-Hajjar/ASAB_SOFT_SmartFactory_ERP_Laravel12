<?php

namespace App\Policies;

use App\Models\Role;
use App\Models\User;
use App\Tenancy\TenantContext;

class RolePolicy
{
    public function __construct(protected TenantContext $context) {}

    public function viewAny(User $user): bool
    {
        return $user->can('roles.view');
    }

    public function create(User $user): bool
    {
        return $user->can('roles.create');
    }

    public function update(User $user, Role $role): bool
    {
        return $this->sameTenant($role) && ! $role->is_system && $user->can('roles.update');
    }

    public function delete(User $user, Role $role): bool
    {
        return $this->sameTenant($role) && ! $role->is_system && $user->can('roles.delete');
    }

    protected function sameTenant(Role $role): bool
    {
        return $this->context->id() !== null && (int) $role->tenant_id === $this->context->id();
    }
}
