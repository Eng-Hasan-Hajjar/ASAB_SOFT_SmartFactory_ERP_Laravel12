<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/** Immutable timeline entry of a correspondence. */
class CorrespondenceAction extends Model
{
    use BelongsToTenant;

    public const UPDATED_AT = null;

    protected $fillable = ['correspondence_id', 'action', 'from_status', 'to_status', 'user_id', 'body', 'meta'];

    protected function casts(): array
    {
        return ['meta' => 'array', 'created_at' => 'datetime'];
    }

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('The correspondence timeline is immutable.'));
        static::deleting(fn () => throw new LogicException('The correspondence timeline is immutable.'));
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
