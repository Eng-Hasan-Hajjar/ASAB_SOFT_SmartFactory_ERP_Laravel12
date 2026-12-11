<?php

namespace Database\Seeders;

use App\Services\PermissionRegistry;
use App\Services\RoleTemplateSynchronizer;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistry::class)->sync();

        // Demo data only outside production (or when explicitly requested
        // with a strong ERP_DEMO_PASSWORD — see Phase02DemoSeeder::demoAllowed()).
        if (Phase02DemoSeeder::demoAllowed()) {
            $this->call(DemoFactoriesSeeder::class);
        } elseif (config('erp.demo.seed')) {
            $this->command?->warn('Demo data skipped: in production ERP_DEMO_PASSWORD must be at least 12 characters and not the documented local default.');
        }

        // Phase 02: idempotent, safe role-template sync for every factory.
        app(RoleTemplateSynchronizer::class)->syncAll();

        if (Phase02DemoSeeder::demoAllowed()) {
            $this->call(Phase02DemoSeeder::class);
        }
    }
}
