<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Tenancy\TenantScope;
use Database\Factories\TenantFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * A factory / industrial establishment (the tenant).
 */
class Tenant extends Model
{
    /** @use HasFactory<TenantFactory> */
    use Auditable, HasFactory, SoftDeletes;

    public const STATUS_ACTIVE = 'active';

    public const STATUS_SUSPENDED = 'suspended';

    protected string $auditName = 'tenant';

    protected $fillable = [
        'slug', 'name_ar', 'name_en', 'legal_name', 'industry', 'tax_number',
        'commercial_register', 'email', 'phone', 'address', 'country', 'status', 'suspended_at',
    ];

    protected function casts(): array
    {
        return ['suspended_at' => 'datetime'];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function isActive(): bool
    {
        return $this->status === self::STATUS_ACTIVE;
    }

    /** Localized display name. */
    public function displayName(?string $locale = null): string
    {
        $locale ??= app()->getLocale();

        return $locale === 'ar' ? $this->name_ar : $this->name_en;
    }

    public function memberships(): HasMany
    {
        return $this->hasMany(Membership::class)->withoutGlobalScope(TenantScope::class);
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'memberships')
            ->withPivot(['id', 'status', 'is_owner'])->withTimestamps();
    }

    public function roles(): HasMany
    {
        return $this->hasMany(Role::class)->withoutGlobalScope(TenantScope::class);
    }

    public function settings(): HasMany
    {
        return $this->hasMany(TenantSetting::class)->withoutGlobalScope(TenantScope::class);
    }
}
