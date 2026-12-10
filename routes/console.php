<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote')->hourly();

// Smart Market Data scheduler that adjusts based on market hours
Schedule::command('market:smart-schedule')->everyFiveSeconds()->withoutOverlapping();

// Final post-close sync (weekdays, 3:40 to 3:45 PM IST, every minute until it succeeds)
// so official NSE closing prices are stored in DB. market:refresh --closing exits early once synced.
Schedule::command('market:refresh --closing')
    ->cron('40-45 15 * * 1-5')
    ->timezone('Asia/Kolkata')
    ->withoutOverlapping();
