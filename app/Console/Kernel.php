<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    /**
     * Define the application's command schedule.
     */
    protected function schedule(Schedule $schedule): void
    {
        // Auto-delete job postings older than 6 months every day at 2:00 AM
        $schedule->command('model:prune')->dailyAt('02:00');

        // Optional: Automatically fetch new Malaysian IT jobs every Monday at 3:00 AM
        $schedule->command('jobs:fetch')->weeklyOn(1, '03:00');
    }

    /**
     * Register the commands for the application.
     */
    protected function commands(): void
    {
        $this->load(__DIR__.'/Commands');

        require base_path('routes/console.php');
    }
}
