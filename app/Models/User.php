<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Tenancy\TenantScope;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use Auditable, HasFactory, Notifiable;

    protected string $auditName = 'user';

    /** @var list<string> */
    protected $auditExclude = ['last_login_at'];

    /** @var list<string> */
    protected $fillable = ['name', 'email', 'password', 'locale', 'theme', 'is_active'];

    /** Defaults mirroring the database so fresh instances are complete. */
    protected $attributes = [
        'locale' => null,
        'theme' => 'system',
        'is_platform_admin' => false,
        'is_active' => true,
        'last_tenant_id' => null,
        'last_login_at' => null,
    ];

    /** @var list<string> */
    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'password' => 'hashed',
            'is_platform_admin' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    /** All memberships across factories (not tenant-scoped on purpose). */
    public function memberships(): HasMany
    {
        return $this->hasMany(Membership::class)->withoutGlobalScope(TenantScope::class);
    }

    public function activeMemberships(): HasMany
    {
        return $this->memberships()
            ->where('status', Membership::STATUS_ACTIVE)
            ->whereHas('tenant', fn ($q) => $q->whereIn('status', Tenant::OPERATIONAL));
    }

    public function lastTenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class, 'last_tenant_id');
    }

    public function belongsToTenant(Tenant $tenant): bool
    {
        return $this->memberships()
            ->where('tenant_id', $tenant->getKey())
            ->where('status', Membership::STATUS_ACTIVE)
            ->exists();
    }

    public function isPlatformAdmin(): bool
    {
        return (bool) $this->is_platform_admin;
    }

    /** Factory the user should land on after login (last used, else first). */
    public function defaultTenant(): ?Tenant
    {
        $memberships = $this->activeMemberships()->with('tenant')->get();

        return $memberships->firstWhere('tenant_id', $this->last_tenant_id)?->tenant
            ?? $memberships->first()?->tenant;
    }

    public function initials(): string
    {
        return mb_strtoupper(collect(preg_split('/\s+/u', trim($this->name)))->take(2)->map(fn ($p) => mb_substr($p, 0, 1))->implode(''));
    }
}
