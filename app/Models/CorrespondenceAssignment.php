<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CorrespondenceAssignment extends Model
{
    use BelongsToTenant;

    public const STATUSES = ['pending', 'received', 'completed', 'superseded'];

    protected $fillable = ['correspondence_id', 'org_unit_id', 'employee_id', 'assigned_by', 'instructions', 'due_date', 'status', 'received_at', 'received_by', 'completed_at'];

    protected $attributes = ['status' => 'pending'];

    protected function casts(): array
    {
        return ['due_date' => 'date', 'received_at' => 'datetime', 'completed_at' => 'datetime'];
    }

    public function correspondence(): BelongsTo
    {
        return $this->belongsTo(Correspondence::class);
    }

    public function orgUnit(): BelongsTo
    {
        return $this->belongsTo(OrgUnit::class);
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function assigner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_by');
    }

    public function receiver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'received_by');
    }
}
