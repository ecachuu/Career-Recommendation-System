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
            // Fetch the most recently saved schedule row (whether recurring `is_active = true` or one-time `is_active = false`)
            $currentSchedule = DB::table('retrieval_schedules')
                ->orderByDesc('schedule_id')
                ->first();

            if (! $currentSchedule) {
                return;
            }

            $now = now();
            $startDatetime = Carbon::parse($currentSchedule->start_datetime);

            // Wait until the Admin's configured start_datetime has arrived
            if ($now->lt($startDatetime)) {
                return;
            }

            // Check the most recent completed run for this specific schedule_id
            $lastRun = DB::table('retrieval_logs')
                ->where('schedule_id', $currentSchedule->schedule_id)
                ->whereIn('status', ['completed', 'success'])
                ->orderByDesc('completed_at')
                ->first();

            $shouldRun = false;

            if (! $currentSchedule->is_active) {
                // ONE-TIME SCHEDULE (`is_active` = false): run once if it hasn't run yet for this schedule_id
                if (! $lastRun) {
                    $shouldRun = true;
                }
            } else {
                // RECURRING SCHEDULE (`is_active` = true): run on start_datetime, then every `frequency_days`
                if (! $lastRun) {
                    $shouldRun = true;
                } else {
                    $stepDays = max(1, (int) $currentSchedule->frequency_days);
                    $nextDue  = $startDatetime->copy();

                    // Advance from `start_datetime` in exact `frequency_days` steps past the last completed run
                    while ($nextDue->lte(Carbon::parse($lastRun->completed_at))) {
                        $nextDue->addDays($stepDays);
                    }

                    if ($now->gte($nextDue)) {
                        $shouldRun = true;
                    }
                }
            }

            if ($shouldRun) {
                Artisan::call('jobs:fetch', [
                    '--schedule' => $currentSchedule->schedule_id,
                ]);
            }
        })->everyMinute()->name('careercompass-jsearch-sync')->withoutOverlapping();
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