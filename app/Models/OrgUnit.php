<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\BelongsToTenant;
use App\Models\Concerns\HasLocalizedName;
use App\Models\Concerns\PreventsCycles;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/** Directorate / department / section / unit — multi-level tree. */
class OrgUnit extends Model
{
    use Auditable, BelongsToTenant, HasFactory, HasLocalizedName, PreventsCycles, SoftDeletes;

    public const TYPES = ['directorate', 'department', 'section', 'unit'];

    protected string $auditName = 'org_unit';

    protected $fillable = ['parent_id', 'type', 'code', 'name_ar', 'name_en', 'description', 'manager_employee_id', 'is_active', 'sort_order'];

    protected $attributes = ['is_active' => true, 'sort_order' => 0, 'parent_id' => null, 'manager_employee_id' => null];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    protected function cycleColumn(): string
    {
        return 'parent_id';
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('sort_order')->orderBy('id');
    }

    public function manager(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'manager_employee_id');
    }

    public function employees(): HasMany
    {
        return $this->hasMany(Employee::class);
    }

    public function positions(): HasMany
    {
        return $this->hasMany(Position::class);
    }
}
