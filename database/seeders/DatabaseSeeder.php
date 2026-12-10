<?php

namespace Database\Seeders;

use App\Services\PermissionRegistry;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistry::class)->sync();

        // Demo data only outside production (or when explicitly requested).
        if (! app()->isProduction() || env('ERP_SEED_DEMO', false)) {
            $this->call(DemoFactoriesSeeder::class);
        }
    }
}
