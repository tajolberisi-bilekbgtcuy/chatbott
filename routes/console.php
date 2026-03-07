<?php

use App\Console\Commands\SendDeadlineReminders;
use App\Console\Commands\NotifyNewModules;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Schedule the command to run daily at 9:00 AM
Schedule::command(SendTrainingReminders::class)->dailyAt('09:00');

// Deadline reminders everyday at 08:00 AM
Schedule::command(SendDeadlineReminders::class)->dailyAt('08:00');

// Check for new modules every hour and notify relevant employees
Schedule::command(NotifyNewModules::class)->hourly();
