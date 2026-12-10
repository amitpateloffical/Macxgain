<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote')->hourly();

// Smart Market Data scheduler that adjusts based on market hours
Schedule::command('market:smart-schedule')->everyFiveSeconds()->withoutOverlapping();

// Final post-close sync at 3:40 PM IST (weekdays) so official NSE closing prices are stored in DB
Schedule::command('market:refresh')
    ->weekdays()
    ->dailyAt('15:40')
    ->timezone('Asia/Kolkata')
    ->withoutOverlapping();
