<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Suspended in HRIS => deactivated here within the hour (needs the cron in docs/13).
Schedule::command('hris:sync')->hourly()->withoutOverlapping();
