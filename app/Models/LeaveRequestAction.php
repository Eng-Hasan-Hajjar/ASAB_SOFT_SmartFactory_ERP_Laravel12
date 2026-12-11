<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/** Immutable approval history of a leave request. */
class LeaveRequestAction extends Model
{
    use BelongsToTenant;

    public const UPDATED_AT = null;

    protected $fillable = ['leave_request_id', 'action', 'from_status', 'to_status', 'user_id', 'note'];

    protected function casts(): array
    {
        return ['created_at' => 'datetime'];
    }

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Leave history is immutable.'));
        static::deleting(fn () => throw new LogicException('Leave history is immutable.'));
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
