<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AttendanceRecord extends Model
{
    use Auditable, BelongsToTenant;

    public const STATUSES = ['present', 'late', 'absent', 'on_leave', 'incomplete'];

    public const SOURCES = ['manual', 'self', 'device', 'import', 'system'];

    protected string $auditName = 'attendance';

    protected $fillable = ['employee_id', 'work_date', 'shift_id', 'check_in_at', 'check_out_at', 'status', 'worked_minutes', 'late_minutes', 'early_leave_minutes', 'overtime_minutes', 'source', 'device_ref', 'notes', 'created_by'];

    protected $attributes = ['worked_minutes' => 0, 'late_minutes' => 0, 'early_leave_minutes' => 0, 'overtime_minutes' => 0, 'source' => 'manual'];

    protected function casts(): array
    {
        return ['work_date' => 'date', 'check_in_at' => 'datetime', 'check_out_at' => 'datetime'];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function shift(): BelongsTo
    {
        return $this->belongsTo(Shift::class);
    }

    public function corrections(): HasMany
    {
        return $this->hasMany(AttendanceCorrection::class)->latest('id');
    }
}
