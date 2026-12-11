<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Basic allowance / deduction data. NOT a payroll engine: amounts are
 * reference data prepared for the accounting phase (F06).
 */
class SalaryComponent extends Model
{
    use Auditable, BelongsToTenant, SoftDeletes;

    public const KINDS = ['allowance', 'deduction'];

    protected string $auditName = 'salary_component';

    public array $auditSensitive = ['amount', 'currency', 'name', 'kind'];

    protected $fillable = ['employee_id', 'kind', 'name', 'amount', 'currency', 'is_recurring', 'effective_from', 'effective_to', 'notes'];

    protected function casts(): array
    {
        return ['amount' => 'decimal:2', 'is_recurring' => 'boolean', 'effective_from' => 'date', 'effective_to' => 'date'];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }
}
