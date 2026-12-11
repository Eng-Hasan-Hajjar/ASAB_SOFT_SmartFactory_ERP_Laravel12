<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\BelongsToTenant;
use App\Models\Concerns\HasAttachments;
use App\Models\Concerns\HasLocalizedName;
use App\Models\Concerns\PreventsCycles;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * A person working in the factory. Not every employee has a login: the
 * optional user_id links the employee to an account that must be a
 * member of the same factory.
 */
class Employee extends Model
{
    use Auditable, BelongsToTenant, HasAttachments, HasFactory, HasLocalizedName, PreventsCycles, SoftDeletes;

    public const EMPLOYMENT_TYPES = ['full_time', 'part_time', 'contract', 'temporary', 'intern'];

    public const STATUSES = ['active', 'on_leave', 'suspended', 'terminated'];

    protected string $auditName = 'employee';

    protected $fillable = [
        'employee_no', 'name_ar', 'name_en', 'gender', 'birth_date', 'nationality', 'phone', 'email', 'address',
        'hire_date', 'employment_type', 'status', 'org_unit_id', 'position_id', 'job_title_id', 'manager_id',
        'facility_node_id', 'shift_id', 'qualifications', 'skills', 'experience', 'notes', 'terminated_at',
    ];

    protected $attributes = ['status' => 'active', 'employment_type' => 'full_time', 'manager_id' => null, 'user_id' => null, 'photo_path' => null];

    protected function casts(): array
    {
        return ['birth_date' => 'date', 'hire_date' => 'date', 'terminated_at' => 'date'];
    }

    protected function cycleColumn(): string
    {
        return 'manager_id';
    }

    public function orgUnit(): BelongsTo
    {
        return $this->belongsTo(OrgUnit::class);
    }

    public function position(): BelongsTo
    {
        return $this->belongsTo(Position::class);
    }

    public function jobTitle(): BelongsTo
    {
        return $this->belongsTo(JobTitle::class);
    }

    public function manager(): BelongsTo
    {
        return $this->belongsTo(self::class, 'manager_id');
    }

    public function subordinates(): HasMany
    {
        return $this->hasMany(self::class, 'manager_id');
    }

    public function facility(): BelongsTo
    {
        return $this->belongsTo(FacilityNode::class, 'facility_node_id');
    }

    public function shift(): BelongsTo
    {
        return $this->belongsTo(Shift::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function contracts(): HasMany
    {
        return $this->hasMany(EmploymentContract::class)->latest('start_date');
    }

    public function salaryComponents(): HasMany
    {
        return $this->hasMany(SalaryComponent::class);
    }

    public function shiftAssignments(): HasMany
    {
        return $this->hasMany(ShiftAssignment::class)->latest('start_date');
    }

    public function attendance(): HasMany
    {
        return $this->hasMany(AttendanceRecord::class);
    }

    public function leaveRequests(): HasMany
    {
        return $this->hasMany(LeaveRequest::class)->latest('start_date');
    }

    public function leaveBalances(): HasMany
    {
        return $this->hasMany(LeaveBalance::class);
    }

    /** Shift effective on a date: dated assignment first, else default shift. */
    public function shiftOn(Carbon $date): ?Shift
    {
        $assignment = ShiftAssignment::query()
            ->where('employee_id', $this->id)
            ->whereDate('start_date', '<=', $date->toDateString())
            ->where(fn ($q) => $q->whereNull('end_date')->orWhereDate('end_date', '>=', $date->toDateString()))
            ->latest('start_date')->with('shift')->first();

        return $assignment?->shift ?? ($this->shift_id ? Shift::query()->find($this->shift_id) : null);
    }

    /** Ids of every employee below this one in the reporting line. @return list<int> */
    public function subordinateIds(): array
    {
        return $this->descendantIds();
    }
}
