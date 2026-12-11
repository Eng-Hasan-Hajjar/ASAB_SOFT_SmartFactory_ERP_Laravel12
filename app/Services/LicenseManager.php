<?php

namespace App\Services;

use App\Models\Tenant;
use App\Models\TenantLicenseEvent;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Commercial licence lifecycle of a factory. Every change is written to the
 * append-only tenant_license_events table (plus the general audit log).
 * Expiry or suspension NEVER deletes factory data.
 */
class LicenseManager
{
    public const LICENSE_FIELDS = ['license_type', 'license_starts_at', 'license_ends_at', 'max_users', 'enabled_modules'];

    public function record(Tenant $tenant, string $action, ?User $actor, array $extra = []): TenantLicenseEvent
    {
        return TenantLicenseEvent::create(array_merge([
            'tenant_id' => $tenant->id,
            'actor_id' => $actor?->id,
            'action' => $action,
        ], $extra));
    }

    /** Apply licence/commercial edits and log what changed. */
    public function update(Tenant $tenant, array $data, ?User $actor): Tenant
    {
        return DB::transaction(function () use ($tenant, $data, $actor) {
            $before = $this->snapshot($tenant);
            $tenant->fill($data)->save();
            $after = $this->snapshot($tenant->fresh());

            $changes = [];
            foreach ($after as $field => $value) {
                if ($before[$field] !== $value) {
                    $changes[$field] = ['from' => $before[$field], 'to' => $value];
                }
            }

            if ($changes !== []) {
                $this->record($tenant, 'license_updated', $actor, [
                    'from_ends_at' => $before['license_ends_at'], 'to_ends_at' => $after['license_ends_at'],
                    'changes' => $changes,
                ]);
            }

            return $tenant;
        });
    }

    /** Extend the licence; an expired factory becomes active (or trial) again. */
    public function renew(Tenant $tenant, Carbon $newEnd, ?string $reason, ?User $actor): Tenant
    {
        if ($newEnd->lt(today())) {
            throw ValidationException::withMessages(['license_ends_at' => __('The new end date must be today or later.')]);
        }

        return DB::transaction(function () use ($tenant, $newEnd, $reason, $actor) {
            $fromStatus = $tenant->effectiveStatus();
            $fromEnds = $tenant->license_ends_at?->toDateString();

            $toStatus = $tenant->status === Tenant::STATUS_EXPIRED || $fromStatus === Tenant::STATUS_EXPIRED
                ? ($tenant->license_type === 'trial' ? Tenant::STATUS_TRIAL : Tenant::STATUS_ACTIVE)
                : $tenant->status;

            $tenant->forceFill([
                'license_ends_at' => $newEnd->toDateString(),
                'license_starts_at' => $tenant->license_starts_at ?? today(),
                'status' => $toStatus,
                'status_changed_at' => $toStatus !== $tenant->status ? now() : $tenant->status_changed_at,
            ])->save();

            $this->record($tenant, 'renewed', $actor, [
                'from_status' => $fromStatus, 'to_status' => $tenant->effectiveStatus(),
                'from_ends_at' => $fromEnds, 'to_ends_at' => $newEnd->toDateString(), 'reason' => $reason,
            ]);

            return $tenant;
        });
    }

    /** Activate / suspend / deactivate. A reason is mandatory when blocking access. */
    public function changeStatus(Tenant $tenant, string $status, ?string $reason, ?User $actor): Tenant
    {
        if (! in_array($status, config('erp.tenant_statuses'), true)) {
            throw ValidationException::withMessages(['status' => __('validation.in', ['attribute' => 'status'])]);
        }

        if (in_array($status, [Tenant::STATUS_SUSPENDED, Tenant::STATUS_INACTIVE], true) && blank($reason)) {
            throw ValidationException::withMessages(['reason' => __('A reason is required to suspend or deactivate a factory.')]);
        }

        return DB::transaction(function () use ($tenant, $status, $reason, $actor) {
            $from = $tenant->effectiveStatus();

            $tenant->forceFill([
                'status' => $status,
                'status_reason' => in_array($status, Tenant::OPERATIONAL, true) ? null : $reason,
                'status_changed_at' => now(),
                'suspended_at' => $status === Tenant::STATUS_SUSPENDED ? now() : null,
            ])->save();

            $this->record($tenant, 'status_changed', $actor, [
                'from_status' => $from, 'to_status' => $tenant->effectiveStatus(), 'reason' => $reason,
            ]);

            return $tenant;
        });
    }

    /** Persist expiry for licences whose end date passed. Returns count. */
    public function expireDue(): int
    {
        $count = 0;

        Tenant::query()->whereIn('status', Tenant::OPERATIONAL)
            ->whereNotNull('license_ends_at')
            ->whereDate('license_ends_at', '<', today()->toDateString())
            ->each(function (Tenant $tenant) use (&$count) {
                $from = $tenant->status;
                $tenant->forceFill(['status' => Tenant::STATUS_EXPIRED, 'status_changed_at' => now()])->save();
                $this->record($tenant, 'expired', null, ['from_status' => $from, 'to_status' => Tenant::STATUS_EXPIRED,
                    'from_ends_at' => $tenant->license_ends_at?->toDateString()]);
                $count++;
            });

        return $count;
    }

    /** @return array<string, mixed> */
    protected function snapshot(Tenant $tenant): array
    {
        $modules = $tenant->enabled_modules;
        if (is_array($modules)) {
            sort($modules);
        }

        return [
            'license_type' => $tenant->license_type,
            'license_starts_at' => $tenant->license_starts_at?->toDateString(),
            'license_ends_at' => $tenant->license_ends_at?->toDateString(),
            'max_users' => $tenant->max_users,
            'enabled_modules' => $modules,
        ];
    }
}
