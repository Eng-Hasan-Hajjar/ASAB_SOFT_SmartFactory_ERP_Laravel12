<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LeaveBalance extends Model
{
    use Auditable, BelongsToTenant;

    protected string $auditName = 'leave_balance';

    protected $fillable = ['employee_id', 'leave_type_id', 'year', 'entitled_days', 'carried_days', 'used_days'];

    protected $attributes = ['entitled_days' => 0, 'carried_days' => 0, 'used_days' => 0];

    protected function casts(): array
    {
        return ['entitled_days' => 'decimal:1', 'carried_days' => 'decimal:1', 'used_days' => 'decimal:1', 'year' => 'integer'];
    }

    public function remaining(): float
    {
        return round((float) $this->entitled_days + (float) $this->carried_days - (float) $this->used_days, 1);
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function leaveType(): BelongsTo
    {
        return $this->belongsTo(LeaveType::class);
    }
}
