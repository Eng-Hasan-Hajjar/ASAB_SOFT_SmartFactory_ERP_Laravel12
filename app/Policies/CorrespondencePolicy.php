<?php

namespace App\Policies;

use App\Models\Correspondence;
use App\Models\User;
use App\Services\CorrespondenceAccess;
use App\Services\CorrespondenceService;
use App\Services\StaffDirectory;
use App\Tenancy\TenantContext;

class CorrespondencePolicy
{
    public function __construct(protected CorrespondenceAccess $access, protected TenantContext $context) {}

    public function viewAny(User $user): bool
    {
        return $user->can('correspondence.view');
    }

    public function view(User $user, Correspondence $c): bool
    {
        return $this->sameTenant($c) && $this->access->canView($user, $c);
    }

    public function create(User $user): bool
    {
        return $user->can('correspondence.create');
    }

    public function update(User $user, Correspondence $c): bool
    {
        return $this->view($user, $c) && $user->can('correspondence.create')
            && in_array($c->status, ['draft', 'registered'], true);
    }

    public function export(User $user): bool
    {
        return $user->can('correspondence.export');
    }

    /** Workflow actions: visibility + status rule + the action's permission. */
    public function transition(User $user, Correspondence $c, string $action): bool
    {
        if (! $this->view($user, $c) || ! CorrespondenceService::allows($action, $c->status)) {
            return false;
        }

        return match ($action) {
            'register' => $user->can('correspondence.create'),
            'assign' => $user->can('correspondence.assign'),
            'receive', 'start', 'await_reply' => $user->can('correspondence.assign') || $this->isAssignee($user, $c),
            'reply' => $user->can('correspondence.reply'),
            'close' => $user->can('correspondence.close'),
            'archive', 'reopen' => $user->can('correspondence.archive'),
            default => false,
        };
    }

    public function note(User $user, Correspondence $c): bool
    {
        return $this->view($user, $c) && ($user->can('correspondence.reply') || $this->isAssignee($user, $c));
    }

    protected function isAssignee(User $user, Correspondence $c): bool
    {
        $employee = app(StaffDirectory::class)->employeeFor($user);
        $units = app(StaffDirectory::class)->unitIdsFor($user);

        return $c->assignments()->whereIn('status', ['pending', 'received'])
            ->where(function ($q) use ($employee, $units) {
                $q->whereRaw('1 = 0');
                if ($employee) {
                    $q->orWhere('employee_id', $employee->id);
                }
                if ($units !== []) {
                    $q->orWhereIn('org_unit_id', $units);
                }
            })->exists();
    }

    protected function sameTenant(Correspondence $c): bool
    {
        return $this->context->id() !== null && (int) $c->tenant_id === $this->context->id();
    }
}
