<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\BelongsToTenant;
use App\Models\Concerns\HasAttachments;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class EmploymentContract extends Model
{
    use Auditable, BelongsToTenant, HasAttachments, SoftDeletes;

    public const TYPES = ['permanent', 'fixed_term', 'probation', 'seasonal', 'consultancy'];

    public const STATUSES = ['draft', 'active', 'expired', 'terminated', 'renewed'];

    protected string $auditName = 'contract';

    /** Shown in the audit viewer only to users holding salary.view. */
    public array $auditSensitive = ['basic_salary', 'currency'];

    protected $fillable = ['employee_id', 'contract_no', 'contract_type', 'start_date', 'end_date', 'status', 'basic_salary', 'currency', 'weekly_hours', 'probation_end_date', 'renewed_from_id', 'terms', 'notes', 'created_by'];

    protected $attributes = ['status' => 'active'];

    protected function casts(): array
    {
        return ['start_date' => 'date', 'end_date' => 'date', 'probation_end_date' => 'date', 'basic_salary' => 'decimal:2', 'weekly_hours' => 'decimal:2'];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function renewedFrom(): BelongsTo
    {
        return $this->belongsTo(self::class, 'renewed_from_id');
    }

    public function daysToEnd(): ?int
    {
        return $this->end_date ? (int) today()->diffInDays($this->end_date, false) : null;
    }

    public function isExpiringSoon(?int $days = null): bool
    {
        $days ??= (int) config('erp.hr.contract_expiry_warning_days', 30);
        $left = $this->daysToEnd();

        return $this->status === 'active' && $left !== null && $left >= 0 && $left <= $days;
    }
}
