<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Gold and silver: 2 RealMarketAPI requests per run. A 31-day month uses at most 4,480 of the 5,000 free requests.
// The metal markets are closed on weekends (UTC), so requests are saved for the working days.
Schedule::command('prices:fetch')->everyFifteenMinutes()->weekdays();
Schedule::command('prices:fetch')->everySixHours()->weekends();
