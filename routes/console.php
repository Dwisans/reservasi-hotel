<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Lepas kuota booking yang tidak dibayar dalam 2 jam (PRD-Backend.md §5.2).
Schedule::command('booking:auto-expire')->everyFiveMinutes();

// Pengingat WhatsApp H-1, agregasi laporan harian, dan reset housekeeping.
Schedule::command('booking:reminder-h1')->dailyAt('09:00');
Schedule::command('report:daily-summary')->dailyAt('00:05');
Schedule::command('housekeeping:daily-reset')->dailyAt('12:00');
