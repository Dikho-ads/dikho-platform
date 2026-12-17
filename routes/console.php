<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('dikho:sync-occasions')->dailyAt('04:30')->withoutOverlapping();
Schedule::command('dikho:push-metrics')->dailyAt('01:30')->withoutOverlapping();
Schedule::command('dikho:refresh-designs')->everyMinute()->withoutOverlapping();
