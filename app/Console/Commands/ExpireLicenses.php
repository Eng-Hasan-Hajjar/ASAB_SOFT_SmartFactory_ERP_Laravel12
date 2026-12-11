<?php

namespace App\Console\Commands;

use App\Services\LicenseManager;
use Illuminate\Console\Command;

class ExpireLicenses extends Command
{
    protected $signature = 'erp:licenses:expire';

    protected $description = 'Mark factories whose licence end date has passed as expired (data is kept)';

    public function handle(LicenseManager $licenses): int
    {
        $this->info($licenses->expireDue().' factory licence(s) marked expired.');

        return self::SUCCESS;
    }
}
