<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/** Immutable record of an authorized attendance correction. */
class AttendanceCorrection extends Model
{
    use BelongsToTenant;

    public const UPDATED_AT = null;

    protected $fillable = ['attendance_record_id', 'old_values', 'new_values', 'reason', 'corrected_by'];

    protected function casts(): array
    {
        return ['old_values' => 'array', 'new_values' => 'array', 'created_at' => 'datetime'];
    }

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Attendance corrections are immutable.'));
        static::deleting(fn () => throw new LogicException('Attendance corrections are immutable.'));
    }

    public function record(): BelongsTo
    {
        return $this->belongsTo(AttendanceRecord::class, 'attendance_record_id');
    }

    public function corrector(): BelongsTo
    {
        return $this->belongsTo(User::class, 'corrected_by');
    }
}
