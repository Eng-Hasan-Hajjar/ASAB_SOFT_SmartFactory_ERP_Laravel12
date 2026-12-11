<?php

namespace App\Console\Commands;

use App\Models\Tenant;
use App\Services\RoleTemplateSynchronizer;
use Illuminate\Console\Command;

/**
 * Safe to run on every deploy: creates missing template roles and grants
 * only never-offered, NON-sensitive permissions to existing template roles.
 */
class SyncRoleTemplates extends Command
{
    protected $signature = 'erp:sync-role-templates {--tenant= : Only this factory slug}';

    protected $description = 'Idempotently sync permission catalog and role templates for every factory';

    public function handle(RoleTemplateSynchronizer $sync): int
    {
        $tenants = Tenant::query()->when($this->option('tenant'), fn ($q, $slug) => $q->where('slug', $slug))->orderBy('id')->get();

        foreach ($tenants as $tenant) {
            $report = $sync->syncTenant($tenant);
            $this->line(sprintf('%s: roles created [%s]; permissions granted %s', $tenant->slug,
                implode(', ', $report['created_roles']) ?: '-', json_encode($report['granted'], JSON_UNESCAPED_UNICODE) ?: '{}'));
        }

        $this->info('Done ('.$tenants->count().' factories).');

        return self::SUCCESS;
    }
}
