<?php

namespace App\Services;

use App\Models\AttendanceCorrection;
use App\Models\AttendanceRecord;
use App\Models\Employee;
use App\Models\LeaveRequest;
use App\Models\User;
use App\Tenancy\TenantContext;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Attendance calculation. Clock times are entered/displayed in the factory
 * timezone and stored in UTC. Night shifts that end after midnight belong
 * to the work date on which they START.
 *
 * Integration with biometric devices is NOT implemented; records carry
 * `source` and `device_ref` so a future device import can use them.
 */
class AttendanceService
{
    public function __construct(
        protected TenantContext $context,
        protected TenantSettings $settings,
        protected AuditLogger $audit,
    ) {}

    public function timezone(): string
    {
        return (string) $this->settings->get($this->context->get(), 'timezone', config('app.timezone'));
    }

    /** Parse a local "Y-m-d H:i" string (factory timezone) into UTC. */
    public function localToUtc(?string $value): ?Carbon
    {
        return $value ? Carbon::parse($value, $this->timezone())->utc() : null;
    }

    /** Fill derived minutes + status on a record (not saved). */
    public function compute(AttendanceRecord $record): AttendanceRecord
    {
        $employee = $record->employee ?? Employee::query()->find($record->employee_id);
        $workDate = Carbon::parse($record->work_date);
        $shift = $record->shift_id ? $record->shift : $employee?->shiftOn($workDate);
        $record->shift_id = $shift?->id;

        $in = $record->check_in_at ? Carbon::parse($record->check_in_at) : null;
        $out = $record->check_out_at ? Carbon::parse($record->check_out_at) : null;

        if ($out && $in && $out->lte($in)) {
            throw ValidationException::withMessages(['check_out_at' => __('Check-out must be after check-in.')]);
        }

        $record->worked_minutes = 0;
        $record->late_minutes = 0;
        $record->early_leave_minutes = 0;
        $record->overtime_minutes = 0;

        if (! $in) {
            $record->status = $this->onApprovedLeave($record->employee_id, $workDate) ? 'on_leave' : 'absent';

            return $record;
        }

        $break = $shift?->break_minutes ?? 0;

        if ($shift) {
            [$start, $end] = $shift->windowFor($workDate, $this->timezone());
            $start = $start->utc();
            $end = $end->utc();
            $late = (int) max(0, $start->diffInMinutes($in, false) - $shift->grace_minutes);
            $record->late_minutes = $late;

            if ($out) {
                $record->early_leave_minutes = (int) max(0, $out->diffInMinutes($end, false));
                $worked = (int) max(0, $in->diffInMinutes($out) - $break);
                $record->worked_minutes = $worked;
                $extra = $worked - $shift->plannedMinutes();
                $record->overtime_minutes = $extra >= (int) config('erp.hr.overtime_threshold_minutes', 15) ? $extra : 0;
            }

            $record->status = $out ? ($late > 0 ? 'late' : 'present') : 'incomplete';

            return $record;
        }

        // No shift: just measure time.
        $record->worked_minutes = $out ? (int) $in->diffInMinutes($out) : 0;
        $record->status = $out ? 'present' : 'incomplete';

        return $record;
    }

    public function onApprovedLeave(int $employeeId, Carbon $date): bool
    {
        return LeaveRequest::query()->where('employee_id', $employeeId)->where('status', LeaveRequest::APPROVED)
            ->whereDate('start_date', '<=', $date->toDateString())->whereDate('end_date', '>=', $date->toDateString())
            ->exists();
    }

    /** Create or update the record of an employee for a work date (manual entry). */
    public function record(Employee $employee, Carbon $workDate, ?Carbon $in, ?Carbon $out, string $source, ?User $by, ?string $notes = null): AttendanceRecord
    {
        return DB::transaction(function () use ($employee, $workDate, $in, $out, $source, $by, $notes) {
            // whereDate: SQLite stores DATE casts with a time part, MySQL does not.
            $record = AttendanceRecord::query()->where('employee_id', $employee->id)
                ->whereDate('work_date', $workDate->toDateString())->lockForUpdate()->first()
                ?? new AttendanceRecord(['employee_id' => $employee->id, 'work_date' => $workDate->toDateString()]);

            if ($record->exists && $source === 'manual') {
                throw ValidationException::withMessages(['work_date' => __('A record already exists for this day. Use a correction instead.')]);
            }

            $record->fill(['check_in_at' => $in, 'check_out_at' => $out, 'source' => $source, 'notes' => $notes, 'created_by' => $by?->id]);
            $record->setRelation('employee', $employee);
            $this->compute($record)->save();

            return $record;
        });
    }

    /** Self-service clock in/out for the employee linked to the user. */
    public function clock(Employee $employee, User $user): AttendanceRecord
    {
        $now = now();
        $localToday = $now->copy()->setTimezone($this->timezone())->startOfDay();

        return DB::transaction(function () use ($employee, $user, $now, $localToday) {
            // An open record from yesterday (night shift) is closed first.
            $open = AttendanceRecord::query()->where('employee_id', $employee->id)
                ->whereNotNull('check_in_at')->whereNull('check_out_at')
                ->whereDate('work_date', '>=', $localToday->copy()->subDay()->toDateString())
                ->lockForUpdate()->latest('work_date')->first();

            if ($open) {
                $open->check_out_at = $now;
                $open->setRelation('employee', $employee);
                $this->compute($open)->save();

                return $open;
            }

            $existing = AttendanceRecord::query()->where('employee_id', $employee->id)
                ->whereDate('work_date', $localToday->toDateString())->first();
            if ($existing && $existing->check_in_at) {
                throw ValidationException::withMessages(['clock' => __('You have already completed attendance for today.')]);
            }

            return $this->record($employee, $localToday, $now, null, 'self', $user);
        });
    }

    /**
     * Authorized correction: keeps an immutable before/after trail.
     *
     * @param  array{check_in_at?: ?Carbon, check_out_at?: ?Carbon, notes?: ?string}  $changes
     */
    public function correct(AttendanceRecord $record, array $changes, string $reason, User $by): AttendanceRecord
    {
        return DB::transaction(function () use ($record, $changes, $reason, $by) {
            $old = $record->only(['check_in_at', 'check_out_at', 'status', 'worked_minutes', 'late_minutes', 'overtime_minutes', 'notes']);
            $record->fill($changes);
            $this->compute($record)->save();
            $new = $record->only(array_keys($old));

            AttendanceCorrection::create([
                'attendance_record_id' => $record->id,
                'old_values' => $this->serialize($old),
                'new_values' => $this->serialize($new),
                'reason' => $reason,
                'corrected_by' => $by->id,
            ]);

            return $record;
        });
    }

    /**
     * Mark scheduled employees without a record as absent (or on leave).
     * Idempotent: existing records are never overwritten.
     */
    public function markAbsences(Carbon $date, ?User $by = null): int
    {
        $count = 0;

        Employee::query()->where('status', 'active')->each(function (Employee $employee) use ($date, $by, &$count) {
            $shift = $employee->shiftOn($date);
            if (! $shift || ! $shift->isWorkDay($date)) {
                return;
            }
            if (AttendanceRecord::query()->where('employee_id', $employee->id)->whereDate('work_date', $date->toDateString())->exists()) {
                return;
            }

            $record = new AttendanceRecord(['employee_id' => $employee->id, 'work_date' => $date->toDateString(), 'source' => 'system', 'created_by' => $by?->id]);
            $record->setRelation('employee', $employee);
            $this->compute($record)->save();
            $count++;
        });

        return $count;
    }

    protected function serialize(array $values): array
    {
        return array_map(fn ($v) => $v instanceof \DateTimeInterface ? Carbon::parse($v)->toIso8601String() : $v, $values);
    }
}
