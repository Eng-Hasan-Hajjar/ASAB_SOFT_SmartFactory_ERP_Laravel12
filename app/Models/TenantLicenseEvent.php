<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/** Append-only licence history entry (platform level). */
class TenantLicenseEvent extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['tenant_id', 'actor_id', 'action', 'from_status', 'to_status', 'from_ends_at', 'to_ends_at', 'reason', 'changes'];

    protected function casts(): array
    {
        return ['changes' => 'array', 'from_ends_at' => 'date', 'to_ends_at' => 'date', 'created_at' => 'datetime'];
    }

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Licence events are immutable.'));
        static::deleting(fn () => throw new LogicException('Licence events are immutable.'));
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}
