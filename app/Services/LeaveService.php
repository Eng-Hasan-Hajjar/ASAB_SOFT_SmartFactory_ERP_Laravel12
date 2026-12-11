<?php

namespace App\Services;

use App\Models\Employee;
use App\Models\LeaveBalance;
use App\Models\LeaveRequest;
use App\Models\LeaveRequestAction;
use App\Models\LeaveType;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Leave workflow: request → approve / reject → (cancel).
 * Balances are updated inside a transaction with the balance row locked.
 */
class LeaveService
{
    /** Working days in the range according to the employee's shifts (all days if no shift). */
    public function countDays(Employee $employee, Carbon $start, Carbon $end): float
    {
        $days = 0;
        for ($d = $start->copy(); $d->lte($end); $d->addDay()) {
            $shift = $employee->shiftOn($d);
            if (! $shift || $shift->isWorkDay($d)) {
                $days++;
            }
        }

        return (float) $days;
    }

    public function balanceFor(Employee $employee, LeaveType $type, int $year, bool $lock = false): LeaveBalance
    {
        LeaveBalance::query()->firstOrCreate(
            ['employee_id' => $employee->id, 'leave_type_id' => $type->id, 'year' => $year],
            ['entitled_days' => $type->annual_days, 'carried_days' => 0, 'used_days' => 0],
        );

        $query = LeaveBalance::query()->where(['employee_id' => $employee->id, 'leave_type_id' => $type->id, 'year' => $year]);

        return ($lock ? $query->lockForUpdate() : $query)->firstOrFail();
    }

    /** Days already reserved by pending requests of this type/year. */
    public function pendingDays(Employee $employee, LeaveType $type, int $year, ?int $exceptId = null): float
    {
        return (float) LeaveRequest::query()->where('employee_id', $employee->id)->where('leave_type_id', $type->id)
            ->where('status', LeaveRequest::PENDING)->whereYear('start_date', $year)
            ->when($exceptId, fn ($q) => $q->where('id', '!=', $exceptId))->sum('days');
    }

    public function request(Employee $employee, LeaveType $type, Carbon $start, Carbon $end, ?string $reason, User $by): LeaveRequest
    {
        if ($end->lt($start)) {
            throw ValidationException::withMessages(['end_date' => __('The end date must be on or after the start date.')]);
        }
        if ($start->year !== $end->year) {
            throw ValidationException::withMessages(['end_date' => __('A leave request cannot span two calendar years; split it into two requests.')]);
        }
        if (! $type->is_active) {
            throw ValidationException::withMessages(['leave_type_id' => __('This leave type is not active.')]);
        }

        return DB::transaction(function () use ($employee, $type, $start, $end, $reason, $by) {
            // Lock the employee row so two simultaneous requests cannot both pass the overlap check.
            Employee::query()->whereKey($employee->id)->lockForUpdate()->first();

            $overlap = LeaveRequest::query()->where('employee_id', $employee->id)
                ->whereIn('status', [LeaveRequest::PENDING, LeaveRequest::APPROVED])
                ->whereDate('start_date', '<=', $end->toDateString())
                ->whereDate('end_date', '>=', $start->toDateString())->exists();
            if ($overlap) {
                throw ValidationException::withMessages(['start_date' => __('This period overlaps another pending or approved leave request.')]);
            }

            $days = $this->countDays($employee, $start, $end);
            if ($days <= 0) {
                throw ValidationException::withMessages(['start_date' => __('The selected period contains no working days.')]);
            }

            $this->assertBalance($employee, $type, $start->year, $days);

            $request = LeaveRequest::create([
                'employee_id' => $employee->id, 'leave_type_id' => $type->id,
                'start_date' => $start->toDateString(), 'end_date' => $end->toDateString(),
                'days' => $days, 'reason' => $reason, 'status' => LeaveRequest::PENDING, 'requested_by' => $by->id,
            ]);
            $this->log($request, 'requested', null, LeaveRequest::PENDING, $by);

            return $request;
        });
    }

    public function approve(LeaveRequest $request, User $by, ?string $note = null): LeaveRequest
    {
        return DB::transaction(function () use ($request, $by, $note) {
            $request = LeaveRequest::query()->whereKey($request->id)->lockForUpdate()->firstOrFail();
            $this->assertPending($request);

            $employee = $request->employee;
            $type = $request->leaveType;
            $year = $request->start_date->year;

            if ($type->requires_balance) {
                $balance = $this->balanceFor($employee, $type, $year, lock: true);
                if (! $type->allow_negative_balance && $balance->remaining() < (float) $request->days) {
                    throw ValidationException::withMessages(['balance' => __('Insufficient leave balance.')]);
                }
                $balance->used_days = (float) $balance->used_days + (float) $request->days;
                $balance->save();
            }

            $request->update(['status' => LeaveRequest::APPROVED, 'decided_by' => $by->id, 'decided_at' => now(), 'decision_note' => $note]);
            $this->log($request, 'approved', LeaveRequest::PENDING, LeaveRequest::APPROVED, $by, $note);

            return $request;
        });
    }

    public function reject(LeaveRequest $request, User $by, string $note): LeaveRequest
    {
        if (blank($note)) {
            throw ValidationException::withMessages(['decision_note' => __('A reason is required to reject a request.')]);
        }

        return DB::transaction(function () use ($request, $by, $note) {
            $request = LeaveRequest::query()->whereKey($request->id)->lockForUpdate()->firstOrFail();
            $this->assertPending($request);
            $request->update(['status' => LeaveRequest::REJECTED, 'decided_by' => $by->id, 'decided_at' => now(), 'decision_note' => $note]);
            $this->log($request, 'rejected', LeaveRequest::PENDING, LeaveRequest::REJECTED, $by, $note);

            return $request;
        });
    }

    /** Pending: by requester or approver. Approved: only before it starts; balance restored. */
    public function cancel(LeaveRequest $request, User $by, ?string $note = null): LeaveRequest
    {
        return DB::transaction(function () use ($request, $by, $note) {
            $request = LeaveRequest::query()->whereKey($request->id)->lockForUpdate()->firstOrFail();
            $from = $request->status;

            if ($from === LeaveRequest::APPROVED) {
                if ($request->start_date->lte(today())) {
                    throw ValidationException::withMessages(['status' => __('A leave that has already started cannot be cancelled.')]);
                }
                if ($request->leaveType->requires_balance) {
                    $balance = $this->balanceFor($request->employee, $request->leaveType, $request->start_date->year, lock: true);
                    $balance->used_days = max(0, (float) $balance->used_days - (float) $request->days);
                    $balance->save();
                }
            } elseif ($from !== LeaveRequest::PENDING) {
                throw ValidationException::withMessages(['status' => __('Only pending or upcoming approved requests can be cancelled.')]);
            }

            $request->update(['status' => LeaveRequest::CANCELLED]);
            $this->log($request, 'cancelled', $from, LeaveRequest::CANCELLED, $by, $note);

            return $request;
        });
    }

    protected function assertBalance(Employee $employee, LeaveType $type, int $year, float $days): void
    {
        if (! $type->requires_balance || $type->allow_negative_balance) {
            return;
        }

        $available = $this->balanceFor($employee, $type, $year)->remaining() - $this->pendingDays($employee, $type, $year);
        if ($available < $days) {
            throw ValidationException::withMessages(['leave_type_id' => __('Insufficient leave balance: :available day(s) available, :days requested.', ['available' => $available, 'days' => $days])]);
        }
    }

    protected function assertPending(LeaveRequest $request): void
    {
        if ($request->status !== LeaveRequest::PENDING) {
            throw ValidationException::withMessages(['status' => __('This request has already been decided.')]);
        }
    }

    protected function log(LeaveRequest $request, string $action, ?string $from, string $to, User $by, ?string $note = null): void
    {
        LeaveRequestAction::create([
            'leave_request_id' => $request->id, 'action' => $action, 'from_status' => $from,
            'to_status' => $to, 'user_id' => $by->id, 'note' => $note,
        ]);
    }
}
