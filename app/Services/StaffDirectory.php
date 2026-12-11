<?php

namespace App\Services;

use App\Models\Employee;
use App\Models\OrgUnit;
use App\Models\User;
use App\Tenancy\TenantContext;

/**
 * Resolves how a signed-in user relates to the factory's organization:
 * their employee record, the units they belong to or manage, and who
 * reports to them. Memoized per request (scoped binding).
 */
class StaffDirectory
{
    /** @var array<string, mixed> */
    protected array $cache = [];

    public function __construct(protected TenantContext $context) {}

    public function employeeFor(?User $user): ?Employee
    {
        if (! $user || ! $this->context->check()) {
            return null;
        }

        $key = 'emp.'.$this->context->id().'.'.$user->id;

        return $this->cache[$key] ??= (Employee::query()->where('user_id', $user->id)->first() ?? false) ?: null;
    }

    /**
     * Units whose restricted items the user may see by membership:
     * their own unit plus every unit (and sub-unit) they manage.
     *
     * @return list<int>
     */
    public function unitIdsFor(?User $user): array
    {
        $employee = $this->employeeFor($user);
        if (! $employee) {
            return [];
        }

        $key = 'units.'.$this->context->id().'.'.$employee->id;

        return $this->cache[$key] ??= (function () use ($employee) {
            $ids = $employee->org_unit_id ? [(int) $employee->org_unit_id] : [];
            foreach (OrgUnit::query()->where('manager_employee_id', $employee->id)->get() as $managed) {
                $ids[] = (int) $managed->id;
                $ids = array_merge($ids, $managed->descendantIds());
            }

            return array_values(array_unique($ids));
        })();
    }

    /** Units the user MANAGES (with descendants) — used for approvals. @return list<int> */
    public function managedUnitIds(?User $user): array
    {
        $employee = $this->employeeFor($user);
        if (! $employee) {
            return [];
        }

        $ids = [];
        foreach (OrgUnit::query()->where('manager_employee_id', $employee->id)->get() as $managed) {
            $ids[] = (int) $managed->id;
            $ids = array_merge($ids, $managed->descendantIds());
        }

        return array_values(array_unique($ids));
    }

    /** Is $user the (direct or indirect) manager of $employee? */
    public function manages(?User $user, Employee $employee): bool
    {
        $me = $this->employeeFor($user);
        if (! $me || $me->id === $employee->id) {
            return false;
        }

        if ($employee->org_unit_id && in_array((int) $employee->org_unit_id, $this->managedUnitIds($user), true)) {
            return true;
        }

        $cursor = $employee;
        for ($i = 0; $i < 50 && $cursor?->manager_id; $i++) {
            if ((int) $cursor->manager_id === (int) $me->id) {
                return true;
            }
            $cursor = Employee::query()->withTrashed()->find($cursor->manager_id);
        }

        return false;
    }

    public function flush(): void
    {
        $this->cache = [];
    }
}
