<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class AdminController extends Controller
{
    /**
     * PAGE 1: Admin Dashboard Overview (`/admin/dashboard`)
     * Displays summary metrics, next scheduled retrieval run, and the 5 latest retrieval logs.
     */
    public function dashboard()
    {
        // Count total job listings currently saved in the `job_postings` table
        $totalPostings = DB::table('job_postings')->count();

        // Fetch the most recent retrieval run that finished with status 'completed' or 'success'
        $lastCompletedLog = DB::table('retrieval_logs')
            ->whereIn('status', ['completed', 'success', 'Completed', 'Success'])
            ->orderByDesc('completed_at')
            ->orderByDesc('retrieval_log_id')
            ->first();

        // Fetch the latest schedule row
        $currentSchedule = DB::table('retrieval_schedules')
            ->orderByDesc('schedule_id')
            ->first();

        // Calculate the exact Carbon timestamp for the next automatic run (returns null if paused/finished)
        $nextRun = $this->computeNextRun($currentSchedule);

        // Fetch the 5 most recent retrieval runs (completed, failed, or in-progress) for the overview table
        $recentLogs = DB::table('retrieval_logs')
            ->orderByDesc('started_at')
            ->orderByDesc('retrieval_log_id')
            ->take(5)
            ->get();

        // Pass all 5 variables into `resources/views/admin/dashboard.blade.php`
        return view('admin.dashboard', compact(
            'totalPostings',
            'lastCompletedLog',
            'currentSchedule',
            'nextRun',
            'recentLogs'
        ));
    }

    /**
     * PAGE 2 (GET): Retrieval Schedule Page (`/admin/schedule`)
     * Shows the active/one-time/completed schedule, the update form, and the last 10 schedule audit records.
     */
    public function schedule()
    {
        /// Fetch the latest schedule record (the one currently in effect)
        $currentSchedule = DB::table('retrieval_schedules')
            ->orderByDesc('schedule_id')
            ->first();

        // Calculate when the next run will occur based on `start_datetime` and `frequency_days`
        $nextRun = $this->computeNextRun($currentSchedule);

        // Fetch the 10 most recent schedule updates for the audit table
        $scheduleHistory = DB::table('retrieval_schedules')
            ->orderByDesc('schedule_id')
            ->take(10)
            ->get();

        return view('admin.schedule', compact(
            'currentSchedule',
            'nextRun',
            'scheduleHistory'
        ));
    }

    /**
     * PAGE 2 (POST): Save New / Updated Retrieval Schedule (`/admin/schedule`)
     * Validates inputs, deactivates previous schedule rows, and inserts a new audit row.
     */
    public function storeSchedule(Request $request)
    {
        // 1. Validate form fields (`frequency_days` accepts 1 = Daily or 7 = Weekly)
        $validated = $request->validate([
            'start_date'     => ['required', 'date'],
            'retrieval_time' => ['required', 'date_format:H:i'],
            'frequency_days' => ['required', 'integer', 'in:1,7'],
            'is_active'      => ['nullable'],
        ]);

        // 2. HTML checkboxes only send a value when checked; `$request->has()` converts that to true (recurring) or false (one-time)
        $isActive = $request->has('is_active');

        // 3. Combine the separate date and time inputs into a single Carbon timestamp
        $startDatetime = Carbon::parse($validated['start_date'] . ' ' . $validated['retrieval_time']);

        // 4. Prevent scheduling any retrieval (recurring OR one-time) in the past
        if ($startDatetime->lt(Carbon::today())) {
            return back()
                ->withInput()
                ->withErrors(['start_date' => 'Choose today or a future start date for the scheduled retrieval.']);
        }

        // 5. Mark all older schedule rows as inactive so only the newly inserted row is active
        DB::table('retrieval_schedules')->update(['is_active' => false]);

        // 6. Insert the new schedule record (`is_active` = true means recurring; false means run once on `start_datetime`)
        DB::table('retrieval_schedules')->insert([
            'frequency_days' => (int) $validated['frequency_days'],
            'start_datetime' => $startDatetime,
            'is_active'      => $isActive,
            'updated_at'     => now(),
            'updated_by'     => Auth::user()->user_id,
        ]);

        // 7. Redirect back with a flash banner confirming whether a recurring or one-time retrieval was scheduled
        return redirect()
            ->route('admin.schedule.index')
            ->with('success', $isActive
                ? 'Recurring retrieval schedule saved.'
                : 'One-time retrieval scheduled for ' . $startDatetime->format('d M Y, h:i A') . '.');
    }

    /**
     * PAGE 3: Retrieval Status Page (`/admin/status`)
     * Lists all JSearch retrieval runs with search and status filtering.
     */
    public function status(Request $request)
    {
        // Start query ordered newest-first
        $query = DB::table('retrieval_logs')
            ->orderByDesc('started_at')
            ->orderByDesc('retrieval_log_id');

        // Filter by status dropdown (`completed`, `failed`, `in_progress`) if not 'all'
        if ($request->filled('status') && $request->status !== 'all') {
            if (strtolower($request->status) === 'completed') {
                $query->whereIn(DB::raw('LOWER(status)'), ['completed', 'success']);
            } else {
                $query->whereRaw('LOWER(status) = ?', [strtolower($request->status)]);
            }
        }

        // PostgreSQL case-insensitive search (`ILIKE`) across log ID, timestamp, or error message
        if ($request->filled('search')) {
            $term = '%' . trim($request->search) . '%';
            $query->where(function ($q) use ($term) {
                $q->whereRaw('CAST(retrieval_log_id AS TEXT) ILIKE ?', [$term])
                  ->orWhereRaw('CAST(started_at AS TEXT) ILIKE ?', [$term])
                  ->orWhere('error_message', 'ILIKE', $term);
            });
        }

        // Paginate 15 rows per page while keeping current search/filter query parameters in pagination links
        $logs = $query->paginate(15)->withQueryString();

        return view('admin.status', compact('logs'));
    }

    /**
     * PAGE 4: Retrieved Job Postings Page (`/admin/postings`)
     * Lists collected job postings with keyword search and city filter.
     */
    public function postings(Request $request)
    {
        // Start query ordered by most recently retrieved listings
        $query = DB::table('job_postings')
            ->orderByDesc('retrieved_at')
            ->orderByDesc('posting_id');

        // Filter by posted date range dropdown if a specific timeframe is selected
        if ($request->filled('posted') && $request->posted !== 'all') {
            if ($request->posted === 'today') {
                $query->whereDate('posted_at', Carbon::today());
            } elseif ($request->posted === '3days') {
                $query->where('posted_at', '>=', Carbon::now()->subDays(3));
            } elseif ($request->posted === '7days') {
                $query->where('posted_at', '>=', Carbon::now()->subDays(7));
            } elseif ($request->posted === '30days') {
                $query->where('posted_at', '>=', Carbon::now()->subDays(30));
            } elseif ($request->posted === 'unknown') {
                $query->whereNull('posted_at');
            }
        }

        // Search across title, employer, city, or country using PostgreSQL `ILIKE`
        if ($request->filled('search')) {
            $term = '%' . trim($request->search) . '%';
            $query->where(function ($q) use ($term) {
                $q->where('job_title', 'ILIKE', $term)
                  ->orWhere('job_employer', 'ILIKE', $term)
                  ->orWhere('job_city', 'ILIKE', $term)
                  ->orWhere('job_country', 'ILIKE', $term);
            });
        }

        // Paginate 15 postings per page
        $postings = $query->paginate(15)->withQueryString();

        return view('admin.postings', compact('postings'));
    }

    /**
     * Helper method: Computes the next upcoming Carbon timestamp from `retrieval_schedules`.
     */
    private function computeNextRun(?object $schedule): ?Carbon
    {
        // Return null if no schedule exists yet
        if (! $schedule) {
            return null;
        }

        $start = Carbon::parse($schedule->start_datetime);
        $now   = now();

        // If `is_active` is false (one-time run), show it as upcoming ONLY if `start_datetime` hasn't passed yet
        if (! $schedule->is_active) {
            return $start->gt($now) ? $start : null;
        }

        // If the configured start date/time is still in the future, that IS the next run
        if ($start->gt($now)) {
            return $start;
        }

        // Otherwise, step forward by `frequency_days` (1 or 7) until we reach the next future occurrence
        $stepDays  = max(1, (int) $schedule->frequency_days);
        $candidate = $start->copy();

        while ($candidate->lte($now)) {
            $candidate->addDays($stepDays);
        }

        return $candidate;
    }
}