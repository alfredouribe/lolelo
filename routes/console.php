<?php

use App\Jobs\PruneRiotDataJob;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// 003 — retention (AC-003-15)
Schedule::job(new PruneRiotDataJob)->dailyAt('04:30')->withoutOverlapping()->onOneServer();
