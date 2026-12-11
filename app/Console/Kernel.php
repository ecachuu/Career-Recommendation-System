<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

class Kernel extends ConsoleKernel
{
    /**
     * Define the application's command schedule.
     */
    protected function schedule(Schedule $schedule): void
    {
        // Auto-delete job postings older than 6 months every day at 2:00 AM
        $schedule->command('model:prune')->dailyAt('02:00');

        // Dynamic JSearch retrieval scheduler controlled by Admin's `retrieval_schedules` table
        $schedule->call(function () {
            $activeSchedule = DB::table('retrieval_schedules')
                ->where('is_active', true)
                ->orderByDesc('schedule_id')
                ->first();

            if (! $activeSchedule) {
                return;
            }

            $now = now();
            $startDatetime = Carbon::parse($activeSchedule->start_datetime);

            // Wait until the Admin's configured start_datetime has arrived
            if ($now->lt($startDatetime)) {
                return;
            }

            // Check the most recent successful run for this schedule
            $lastRun = DB::table('retrieval_logs')
                ->where('schedule_id', $activeSchedule->schedule_id)
                ->where('status', 'success')
                ->orderByDesc('completed_at')
                ->first();

            $shouldRun = false;

            if (! $lastRun) {
                $shouldRun = true;
            } else {
                $nextDue = Carbon::parse($lastRun->completed_at)->addDays((int) $activeSchedule->frequency_days);
                if ($now->gte($nextDue)) {
                    $shouldRun = true;
                }
            }

            if ($shouldRun) {
                Artisan::call('jobs:fetch', [
                    '--schedule' => $activeSchedule->schedule_id,
                ]);
            }
        })->hourly()->name('careercompass-jsearch-sync')->withoutOverlapping();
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