<?php

namespace App\Services;

use App\Models\Membership;
use App\Models\Role;
use App\Models\Tenant;
use App\Models\User;
use App\Tenancy\TenantContext;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Creates a fully usable factory: tenant row, role templates, default
 * settings and the owner membership — atomically.
 */
class TenantProvisioner
{
    public function __construct(
        protected TenantContext $context,
        protected PermissionRegistry $permissions,
        protected TenantSettings $settings,
        protected RoleTemplateSynchronizer $templates,
    ) {}

    /**
     * @param  array<string, mixed>  $attributes
     * @param  array<string, mixed>  $settings
     */
    public function provision(array $attributes, User $owner, array $settings = []): Tenant
    {
        return DB::transaction(function () use ($attributes, $owner, $settings) {
            $attributes['slug'] = $this->uniqueSlug($attributes['slug'] ?? $attributes['name_en'] ?? $attributes['name_ar']);
            $attributes['status'] ??= Tenant::STATUS_ACTIVE;

            $tenant = Tenant::create($attributes);

            // Template roles + rollout bookkeeping (new factory = full templates).
            $this->templates->syncTenant($tenant);

            $this->context->run($tenant, function () use ($tenant, $owner, $settings) {

                $membership = Membership::create([
                    'user_id' => $owner->getKey(),
                    'status' => Membership::STATUS_ACTIVE,
                    'is_owner' => true,
                    'joined_at' => now(),
                ]);
                $ownerRole = Role::query()->where('key', Role::OWNER)->firstOrFail();
                $membership->syncRoles([$ownerRole->id]);

                if ($settings !== []) {
                    $this->settings->put($tenant, $settings);
                }
            });

            if (! $owner->last_tenant_id) {
                $owner->forceFill(['last_tenant_id' => $tenant->id])->saveQuietly();
            }

            return $tenant;
        });
    }

    public function uniqueSlug(string $source): string
    {
        $base = Str::slug(Str::ascii($source)) ?: 'factory';
        $base = Str::limit($base, 40, '');
        $slug = $base;
        $i = 2;

        while (Tenant::withTrashed()->where('slug', $slug)->exists() || in_array($slug, ['platform', 'admin', 'api'], true)) {
            $slug = $base.'-'.$i++;
        }

        return $slug;
    }
}
