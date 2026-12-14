<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('sppg:mark-auto-alpha')->everyFifteenMinutes()->timezone('Asia/Jakarta');
Schedule::command('sppg:check-missed-deadlines')->everyFifteenMinutes()->timezone('Asia/Jakarta');
