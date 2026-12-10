<?php

namespace App\Services;

use App\Models\Tenant;
use App\Models\TenantSetting;
use App\Tenancy\TenantContext;

/**
 * Typed key/value preferences per factory with config defaults.
 */
class TenantSettings
{
    public function __construct(protected TenantContext $context) {}

    public function get(Tenant $tenant, string $key, mixed $default = null): mixed
    {
        return $this->all($tenant)[$key] ?? $default;
    }

    /** @return array<string, mixed> */
    public function all(Tenant $tenant): array
    {
        $stored = TenantSetting::withoutTenancy()
            ->where('tenant_id', $tenant->getKey())
            ->pluck('value', 'key')
            ->all();

        return array_merge(config('erp.setting_defaults', []), $stored);
    }

    /** @param array<string, mixed> $values */
    public function put(Tenant $tenant, array $values): void
    {
        $this->context->run($tenant, function () use ($values) {
            foreach ($values as $key => $value) {
                $setting = TenantSetting::query()->firstOrNew(['key' => $key]);
                $setting->value = $value;
                $setting->save();
            }
        });
    }
}
