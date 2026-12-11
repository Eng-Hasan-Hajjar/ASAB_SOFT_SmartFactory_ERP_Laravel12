<?php

namespace App\Policies;

use App\Models\User;
use App\Tenancy\TenantContext;
use Illuminate\Database\Eloquent\Model;

/**
 * Base policy for factory-owned records: a permission check PLUS a
 * defence-in-depth check that the record belongs to the current factory.
 */
abstract class TenantResourcePolicy
{
    protected string $viewPermission;

    protected string $managePermission;

    public function viewAny(User $user): bool
    {
        return $user->can($this->viewPermission);
    }

    public function view(User $user, Model $model): bool
    {
        return $this->sameTenant($model) && $user->can($this->viewPermission);
    }

    public function create(User $user): bool
    {
        return $user->can($this->managePermission);
    }

    public function update(User $user, Model $model): bool
    {
        return $this->sameTenant($model) && $user->can($this->managePermission);
    }

    public function delete(User $user, Model $model): bool
    {
        return $this->update($user, $model);
    }

    public function restore(User $user, Model $model): bool
    {
        return $this->update($user, $model);
    }

    protected function sameTenant(Model $model): bool
    {
        $current = app(TenantContext::class)->id();

        return $current !== null && (int) $model->getAttribute('tenant_id') === $current;
    }
}
