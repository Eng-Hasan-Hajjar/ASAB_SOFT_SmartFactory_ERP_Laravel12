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

    public const STATUS_TRIAL = 'trial';

    public const STATUS_ACTIVE = 'active';

    public const STATUS_SUSPENDED = 'suspended';

    public const STATUS_EXPIRED = 'expired';

    public const STATUS_INACTIVE = 'inactive';

    /** Statuses that allow members to work in the factory. */
    public const OPERATIONAL = [self::STATUS_TRIAL, self::STATUS_ACTIVE];

    protected string $auditName = 'tenant';

    protected $fillable = [
        'slug', 'name_ar', 'name_en', 'legal_name', 'industry', 'tax_number',
        'commercial_register', 'email', 'phone', 'address', 'country', 'status', 'suspended_at',
        // Phase 02 — commercial / licensing
        'city', 'contact_person', 'contact_phone', 'contact_email', 'license_type', 'license_starts_at',
        'license_ends_at', 'max_users', 'enabled_modules', 'status_reason', 'status_changed_at',
    ];

    /** Defaults mirroring the database so fresh instances are complete. */
    protected $attributes = [
        'status' => self::STATUS_ACTIVE,
        'license_type' => 'standard',
        'license_starts_at' => null,
        'license_ends_at' => null,
        'max_users' => null,
        'enabled_modules' => null,
        'status_reason' => null,
    ];

    protected function casts(): array
    {
        return [
            'suspended_at' => 'datetime',
            'status_changed_at' => 'datetime',
            'license_starts_at' => 'date',
            'license_ends_at' => 'date',
            'max_users' => 'integer',
            'enabled_modules' => 'array',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    /**
     * Status after applying the licence end date: an active/trial factory
     * whose licence ended is treated as expired even before the nightly
     * `erp:licenses:expire` command persists it. Data is never deleted.
     */
    public function effectiveStatus(): string
    {
        if (in_array($this->status, self::OPERATIONAL, true)
            && $this->license_ends_at !== null
            && $this->license_ends_at->lt(today())) {
            return self::STATUS_EXPIRED;
        }

        return $this->status;
    }

    /** Members may use the factory (trial or active and not expired). */
    public function isActive(): bool
    {
        return in_array($this->effectiveStatus(), self::OPERATIONAL, true);
    }

    /** Days left on the licence (negative when past), null = open-ended. */
    public function licenseDaysRemaining(): ?int
    {
        return $this->license_ends_at ? (int) today()->diffInDays($this->license_ends_at, false) : null;
    }

    public function hasModule(string $module): bool
    {
        return $this->enabled_modules === null || in_array($module, $this->enabled_modules, true);
    }

    public function activeMemberCount(): int
    {
        return $this->memberships()->where('status', Membership::STATUS_ACTIVE)->count();
    }

    public function userLimitReached(int $adding = 1): bool
    {
        return $this->max_users !== null && $this->activeMemberCount() + $adding > $this->max_users;
    }

    /** Filter by EFFECTIVE status (end date taken into account). */
    public function scopeEffectiveStatus($query, string $status)
    {
        $today = today()->toDateString();

        return match ($status) {
            self::STATUS_EXPIRED => $query->where(fn ($q) => $q->where('status', self::STATUS_EXPIRED)
                ->orWhere(fn ($w) => $w->whereIn('status', self::OPERATIONAL)->whereDate('license_ends_at', '<', $today))),
            self::STATUS_TRIAL, self::STATUS_ACTIVE => $query->where('status', $status)
                ->where(fn ($q) => $q->whereNull('license_ends_at')->orWhereDate('license_ends_at', '>=', $today)),
            default => $query->where('status', $status),
        };
    }

    public function licenseEvents(): HasMany
    {
        return $this->hasMany(TenantLicenseEvent::class)->latest('id');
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
