<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\BelongsToTenant;
use App\Models\Concerns\HasLocalizedName;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class LeaveType extends Model
{
    use Auditable, BelongsToTenant, HasLocalizedName, SoftDeletes;

    protected string $auditName = 'leave_type';

    protected $fillable = ['code', 'name_ar', 'name_en', 'annual_days', 'is_paid', 'requires_balance', 'allow_negative_balance', 'color', 'is_active'];

    protected $attributes = ['is_active' => true, 'is_paid' => true, 'requires_balance' => true, 'allow_negative_balance' => false, 'annual_days' => 0];

    protected function casts(): array
    {
        return ['annual_days' => 'decimal:1', 'is_paid' => 'boolean', 'requires_balance' => 'boolean', 'allow_negative_balance' => 'boolean', 'is_active' => 'boolean'];
    }
}
