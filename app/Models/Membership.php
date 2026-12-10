<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\BelongsToTenant;
use App\Services\PermissionRegistry;
use App\Tenancy\TenantScope;
use Database\Factories\MembershipFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Collection;

class Membership extends Model
{
    /** @use HasFactory<MembershipFactory> */
    use Auditable, BelongsToTenant, HasFactory;

    public const STATUS_ACTIVE = 'active';

    public const STATUS_SUSPENDED = 'suspended';

    protected string $auditName = 'membership';

    protected $fillable = ['tenant_id', 'user_id', 'status', 'is_owner', 'job_title', 'invited_by', 'joined_at'];

    protected function casts(): array
    {
        return ['is_owner' => 'boolean', 'joined_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function inviter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'invited_by');
    }

    /**
     * Not tenant-scoped on purpose: the composite foreign keys on
     * membership_role already guarantee roles of the SAME factory.
     */
    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class, 'membership_role')->withPivot('tenant_id')
            ->withoutGlobalScope(TenantScope::class);
    }

    public function isActive(): bool
    {
        return $this->status === self::STATUS_ACTIVE;
    }

    /** @return Collection<int, string> */
    public function permissionKeys(): Collection
    {
        if ($this->is_owner) {
            return collect(app(PermissionRegistry::class)->all());
        }

        return $this->roles->flatMap(fn (Role $role) => $role->permissions->pluck('key'))->unique()->values();
    }

    public function hasPermission(string $permission): bool
    {
        return $this->isActive() && $this->permissionKeys()->contains($permission);
    }

    /**
     * Sync roles while stamping tenant_id on the pivot (required by the
     * composite same-tenant foreign keys).
     *
     * @param  array<int, int>  $roleIds
     */
    public function syncRoles(array $roleIds): void
    {
        $payload = collect($roleIds)->mapWithKeys(fn ($id) => [(int) $id => ['tenant_id' => $this->tenant_id]])->all();
        $this->roles()->sync($payload);
        $this->unsetRelation('roles');
    }
}
