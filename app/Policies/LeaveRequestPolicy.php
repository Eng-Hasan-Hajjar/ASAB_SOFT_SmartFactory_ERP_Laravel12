<?php

namespace App\Policies;

use App\Models\LeaveRequest;
use App\Models\User;
use App\Services\StaffDirectory;
use Illuminate\Database\Eloquent\Model;

/**
 * Approval rules:
 *  - leaves.manage approves any request;
 *  - leaves.approve approves requests of employees the user manages
 *    (direct/indirect report, or member of a unit the user manages);
 *  - nobody approves their own request (separation of duties).
 */
class LeaveRequestPolicy extends TenantResourcePolicy
{
    protected string $viewPermission = 'leaves.view';

    protected string $managePermission = 'leaves.manage';

    public function view(User $user, Model $request): bool
    {
        if (! $this->sameTenant($request)) {
            return false;
        }

        return $user->can('leaves.view') || $this->isOwn($user, $request)
            || app(StaffDirectory::class)->manages($user, $request->employee);
    }

    public function create(User $user): bool
    {
        return $user->can('leaves.request') || $user->can('leaves.manage');
    }

    public function decide(User $user, LeaveRequest $request): bool
    {
        if (! $this->sameTenant($request) || $request->status !== LeaveRequest::PENDING || $this->isOwn($user, $request)) {
            return false;
        }

        if ($user->can('leaves.manage')) {
            return true;
        }

        return $user->can('leaves.approve') && app(StaffDirectory::class)->manages($user, $request->employee);
    }

    public function cancel(User $user, LeaveRequest $request): bool
    {
        if (! $this->sameTenant($request) || ! in_array($request->status, [LeaveRequest::PENDING, LeaveRequest::APPROVED], true)) {
            return false;
        }

        return ($this->isOwn($user, $request) && $user->can('leaves.request'))
            || $user->can('leaves.manage')
            || ($user->can('leaves.approve') && app(StaffDirectory::class)->manages($user, $request->employee));
    }

    protected function isOwn(User $user, LeaveRequest $request): bool
    {
        $employee = app(StaffDirectory::class)->employeeFor($user);

        return $employee !== null && (int) $employee->id === (int) $request->employee_id;
    }
}
