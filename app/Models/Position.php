<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\BelongsToTenant;
use App\Models\Concerns\HasLocalizedName;
use App\Models\Concerns\PreventsCycles;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/** A position in the org chart with its supervisory (reports-to) line. */
class Position extends Model
{
    use Auditable, BelongsToTenant, HasLocalizedName, PreventsCycles, SoftDeletes;

    protected string $auditName = 'position';

    protected $fillable = ['org_unit_id', 'job_title_id', 'reports_to_id', 'code', 'name_ar', 'name_en', 'responsibilities', 'grade', 'headcount', 'is_active'];

    protected $attributes = ['is_active' => true, 'headcount' => 1, 'reports_to_id' => null];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'headcount' => 'integer'];
    }

    protected function cycleColumn(): string
    {
        return 'reports_to_id';
    }

    public function orgUnit(): BelongsTo
    {
        return $this->belongsTo(OrgUnit::class);
    }

    public function jobTitle(): BelongsTo
    {
        return $this->belongsTo(JobTitle::class);
    }

    public function reportsTo(): BelongsTo
    {
        return $this->belongsTo(self::class, 'reports_to_id');
    }

    public function subordinates(): HasMany
    {
        return $this->hasMany(self::class, 'reports_to_id');
    }

    public function employees(): HasMany
    {
        return $this->hasMany(Employee::class);
    }
}
