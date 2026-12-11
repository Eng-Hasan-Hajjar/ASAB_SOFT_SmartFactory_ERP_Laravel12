<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\BelongsToTenant;
use App\Models\Concerns\HasLocalizedName;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

class Shift extends Model
{
    use Auditable, BelongsToTenant, HasLocalizedName, SoftDeletes;

    public const KINDS = ['morning', 'evening', 'night', 'custom'];

    protected string $auditName = 'shift';

    protected $fillable = ['code', 'name_ar', 'name_en', 'kind', 'start_time', 'end_time', 'break_minutes', 'grace_minutes', 'work_days', 'color', 'is_active'];

    protected $attributes = ['is_active' => true, 'break_minutes' => 0, 'grace_minutes' => 0];

    protected function casts(): array
    {
        return ['work_days' => 'array', 'is_active' => 'boolean', 'break_minutes' => 'integer', 'grace_minutes' => 'integer'];
    }

    /** End time at or before start time means the shift ends the next day. */
    public function crossesMidnight(): bool
    {
        return substr((string) $this->end_time, 0, 5) <= substr((string) $this->start_time, 0, 5);
    }

    /** Planned net minutes (span minus break). */
    public function plannedMinutes(): int
    {
        [$start, $end] = $this->windowFor(Carbon::parse('2026-01-05'));

        return max(0, (int) $start->diffInMinutes($end) - $this->break_minutes);
    }

    /**
     * Start / end datetimes of this shift for a given work date.
     *
     * @return array{0: Carbon, 1: Carbon}
     */
    public function windowFor(Carbon $workDate, ?string $timezone = null): array
    {
        $tz = $timezone ?? config('app.timezone');
        $start = Carbon::parse($workDate->toDateString().' '.substr((string) $this->start_time, 0, 5), $tz);
        $end = Carbon::parse($workDate->toDateString().' '.substr((string) $this->end_time, 0, 5), $tz);

        if ($this->crossesMidnight()) {
            $end->addDay();
        }

        return [$start, $end];
    }

    public function isWorkDay(Carbon $date): bool
    {
        return in_array($date->dayOfWeek, array_map('intval', $this->work_days ?? []), true);
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(ShiftAssignment::class);
    }
}
