<?php

namespace App\Models\Concerns;

use App\Models\Tenant;
use App\Tenancy\MissingTenantException;
use App\Tenancy\TenantContext;
use App\Tenancy\TenantScope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Makes a model tenant-owned: automatic tenant_id filling, a strict global
 * scope, and a guard that blocks writing rows of another factory.
 */
trait BelongsToTenant
{
    public static function bootBelongsToTenant(): void
    {
        static::addGlobalScope(new TenantScope);

        static::creating(function (Model $model) {
            $current = app(TenantContext::class)->id();

            if (! $model->getAttribute('tenant_id')) {
                if ($current === null) {
                    throw MissingTenantException::forModel($model::class);
                }
                $model->setAttribute('tenant_id', $current);
            } elseif ($current !== null && (int) $model->getAttribute('tenant_id') !== $current) {
                throw MissingTenantException::mismatch($model::class);
            }
        });

        static::updating(function (Model $model) {
            $current = app(TenantContext::class)->id();
            if ($model->isDirty('tenant_id')) {
                throw MissingTenantException::mismatch($model::class);
            }
            if ($current !== null && (int) $model->getAttribute('tenant_id') !== $current) {
                throw MissingTenantException::mismatch($model::class);
            }
        });
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    /** Query across all factories — platform/admin/console use only. */
    public static function withoutTenancy(): Builder
    {
        return static::query()->withoutGlobalScope(TenantScope::class);
    }
}
