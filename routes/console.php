<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Phase 02: persist licence expiry nightly (factory data is never deleted).
Schedule::command('erp:licenses:expire')->dailyAt('00:15');
