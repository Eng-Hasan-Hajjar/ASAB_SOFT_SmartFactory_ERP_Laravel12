<?php

namespace App\Policies;

use App\Models\Employee;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class EmployeePolicy extends TenantResourcePolicy
{
    protected string $viewPermission = 'employees.view';

    protected string $managePermission = 'employees.update';

    /** Staff can always see their own file (without salary data). */
    public function view(User $user, Model $model): bool
    {
        return $this->sameTenant($model)
            && ($user->can('employees.view') || ((int) $model->user_id === (int) $user->id && $model->user_id !== null));
    }

    public function create(User $user): bool
    {
        return $user->can('employees.create');
    }

    public function delete(User $user, Model $model): bool
    {
        return $this->sameTenant($model) && $user->can('employees.archive');
    }

    public function restore(User $user, Model $model): bool
    {
        return $this->delete($user, $model);
    }

    public function documents(User $user, Employee $employee): bool
    {
        return $this->sameTenant($employee) && $user->can('employees.documents');
    }

    public function linkUser(User $user, Employee $employee): bool
    {
        return $this->sameTenant($employee) && $user->can('employees.link_user');
    }

    public function viewSalary(User $user, Employee $employee): bool
    {
        return $this->sameTenant($employee) && $user->can('salary.view');
    }

    public function manageSalary(User $user, Employee $employee): bool
    {
        return $this->sameTenant($employee) && $user->can('salary.manage');
    }

    public function viewContracts(User $user, Employee $employee): bool
    {
        return $this->sameTenant($employee) && $user->can('contracts.view');
    }

    public function manageContracts(User $user, Employee $employee): bool
    {
        return $this->sameTenant($employee) && $user->can('contracts.manage');
    }
}
