<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Lepas kuota booking yang tidak dibayar dalam 2 jam (PRD-Backend.md §5.2).
Schedule::command('booking:auto-expire')->everyFiveMinutes();
