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

/**
 * Technical / industrial structure as one typed tree:
 * branch → site → building → hall → production line → work center → station.
 * Later phases (assets, maintenance, manufacturing) reference these nodes.
 */
class FacilityNode extends Model
{
    use Auditable, BelongsToTenant, HasFactory, HasLocalizedName, PreventsCycles, SoftDeletes;

    /** Ordered from broadest to narrowest; a child must be of a later type. */
    public const TYPES = ['branch', 'site', 'building', 'hall', 'production_line', 'work_center', 'station'];

    protected string $auditName = 'facility';

    protected $fillable = ['parent_id', 'type', 'code', 'name_ar', 'name_en', 'description', 'address', 'responsible_employee_id', 'responsibilities', 'capacity', 'capacity_unit', 'specs', 'is_active', 'sort_order'];

    protected $attributes = ['is_active' => true, 'sort_order' => 0, 'parent_id' => null];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'specs' => 'array', 'capacity' => 'decimal:3'];
    }

    protected function cycleColumn(): string
    {
        return 'parent_id';
    }

    public static function typeRank(string $type): int
    {
        return (int) array_search($type, self::TYPES, true);
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('sort_order')->orderBy('id');
    }

    public function responsible(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'responsible_employee_id');
    }

    public function employees(): HasMany
    {
        return $this->hasMany(Employee::class);
    }

    public function documents(): HasMany
    {
        return $this->hasMany(TechnicalDocument::class);
    }
}
