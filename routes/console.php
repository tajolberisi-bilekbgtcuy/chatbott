<?php

use App\Console\Commands\SendTrainingReminders;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Schedule the command to run daily at 9:00 AM
Schedule::command(SendTrainingReminders::class)->dailyAt('09:00');
