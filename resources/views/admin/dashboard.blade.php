{{-- Inherit the persistent left-rail sidebar & base CSS variables from `layouts/template.blade.php` --}}
@extends('layouts.template')

{{-- Set the browser tab title for this page --}}
@section('title', 'Admin Overview — CareerCompass')

{{-- Inject everything inside `@section('content')` into the main workspace slot of `template.blade.php` --}}
@section('content')
  <style>
    /* Bottom-bordered header matching the student dashboard's editorial layout */
    .admin-head {
      padding-bottom: 24px;
      border-bottom: 1px solid var(--border);
      display: flex;
      justify-content: space-between;
      align-items: flex-end;
      flex-wrap: wrap;
      gap: 16px;
    }

    /* Small uppercase coral section label above the main page heading */
    .eyebrow {
      font-size: 12px;
      font-weight: 800;
      letter-spacing: 0.08em;
      text-transform: uppercase;
      color: var(--coral);
      margin-bottom: 6px;
    }

    /* 3-column typographic KPI strip separated by crisp hairline vertical dividers */
    .metric-strip {
      display: grid;
      grid-template-columns: repeat(3, minmax(0, 1fr));
      border-bottom: 1px solid var(--border);
    }

    /* Individual KPI column inside the metric strip */
    .metric-cell {
      padding: 26px 28px 26px 0;
      margin-right: 28px;
      border-right: 1px solid var(--border);
    }

    /* Remove the right border and extra right spacing on the 3rd (last) KPI column */
    .metric-cell:last-child {
      border-right: 0;
      margin-right: 0;
      padding-right: 0;
    }

    /* Large bold numeric value inside each KPI column */
    .metric-num {
      font: 800 32px "Manrope", sans-serif;
      color: var(--ink);
      margin: 6px 0 4px;
    }

    /* Minimal full-width hairline table for recent retrieval runs */
    .clean-table {
      width: 100%;
      border-collapse: collapse;
      margin-top: 14px;
      font-size: 14px;
    }

    /* Uppercase muted column headers for the table */
    .clean-table th {
      text-align: left;
      font-size: 11px;
      text-transform: uppercase;
      letter-spacing: 0.08em;
      color: var(--muted);
      padding: 10px 8px;
      border-bottom: 1px solid var(--border);
    }

    /* Table row cells separated by subtle horizontal borders */
    .clean-table td {
      padding: 14px 8px;
      border-bottom: 1px solid var(--border);
    }

    /* Base pill styling for retrieval run status badges */
    .status-pill {
      display: inline-block;
      font-size: 11px;
      font-weight: 700;
      padding: 3px 10px;
      border-radius: 999px;
      text-transform: capitalize;
    }

    /* Color variants for completed (green), failed (coral), and pending/running (amber) */
    .status-completed { background: var(--accent-soft); color: var(--accent); }
    .status-failed    { background: var(--coral-soft); color: #9c4a35; }
    .status-pending   { background: #fdf0dc; color: #9a5b13; }

    /* Responsive rule: stack the 3 KPI columns vertically on screens narrower than 960px */
    @media (max-width: 960px) {
      .metric-strip { grid-template-columns: 1fr; }
      .metric-cell { border-right: 0; border-bottom: 1px solid var(--border); padding: 18px 0; margin-right: 0; }
    }
  </style>

  {{-- Top Page Title & Primary Shortcut Button to Configure Schedule --}}
  <div class="admin-head">
    <div>
      <div class="eyebrow">Administrator Console</div>
      <h1 style="font-size:clamp(28px, 3.2vw, 38px);">Job Market Data Overview</h1>
    </div>
    {{-- Links directly to `AdminController@schedule` (`admin.schedule.index`) --}}
    <a href="{{ route('admin.schedule.index') }}" class="btn btn-primary">Configure Schedule →</a>
  </div>

  {{-- 3-Column KPI Metric Strip --}}
  <div class="metric-strip">
    {{-- Metric 1: Total count of rows stored in the `job_postings` table --}}
    <div class="metric-cell">
      <div style="font-size:12px; font-weight:700; text-transform:uppercase; letter-spacing:0.06em; color:var(--muted);">
        Retrieved Job Postings
      </div>
      {{-- Formats `$totalPostings` with thousands commas (e.g., 1,248) --}}
      <div class="metric-num">{{ number_format($totalPostings) }}</div>
      <div style="font-size:13px; color:var(--muted);">Stored in PostgreSQL database</div>
    </div>

    {{-- Metric 2: Timestamp and posting count from the latest `completed` row in `retrieval_logs` --}}
    <div class="metric-cell">
      <div style="font-size:12px; font-weight:700; text-transform:uppercase; letter-spacing:0.06em; color:var(--muted);">
        Last Completed Retrieval
      </div>
      <div class="metric-num" style="font-size:26px;">
        {{-- Show formatted date if a completed run exists; otherwise show fallback text --}}
        {{ $lastCompletedLog ? \Carbon\Carbon::parse($lastCompletedLog->completed_at)->format('d M Y') : 'No runs yet' }}
      </div>
      <div style="font-size:13px; color:var(--muted);">
        {{-- Show completion time + retrieved count, or a prompt to run retrieval --}}
        {{ $lastCompletedLog ? \Carbon\Carbon::parse($lastCompletedLog->completed_at)->format('h:i A') . ' · ' . $lastCompletedLog->postings_retrieved . ' postings' : 'Run a retrieval to populate' }}
      </div>
    </div>

    {{-- Metric 3: Next upcoming run date/time calculated from `retrieval_schedules` (supports both recurring & one-time) --}}
    <div class="metric-cell">
      <div style="font-size:12px; font-weight:700; text-transform:uppercase; letter-spacing:0.06em; color:var(--muted);">
        Next Scheduled Run
      </div>
      {{-- Text displays in forest green if `$nextRun` is scheduled, or coral if none is upcoming --}}
      <div class="metric-num" style="font-size:26px; color:{{ $nextRun ? 'var(--accent)' : 'var(--coral)' }};">
        {{ $nextRun ? $nextRun->format('d M Y') : 'None scheduled' }}
      </div>
      <div style="font-size:13px; color:var(--muted);">
        {{-- Show run time + recurring interval (`Every day` / `Every 7 days`) OR `One-time run` --}}
        @if ($nextRun && $currentSchedule)
          {{ $nextRun->format('h:i A') }} · {{ $currentSchedule->is_active ? 'Every ' . ($currentSchedule->frequency_days == 1 ? 'day' : $currentSchedule->frequency_days . ' days') : 'One-time run' }}
        @else
          No upcoming retrieval scheduled
        @endif
      </div>
    </div>
  </div>

  {{-- Full-Width Recent Retrieval Activity Section (System Management moved to sidebar) --}}
  <div style="padding-top:32px;">
    <div style="display:flex; justify-content:space-between; align-items:center;">
      <h2 style="font-size:20px;">Recent Retrieval Activity</h2>
      {{-- Links to the full searchable Retrieval Status page (`admin.status.index`) --}}
      <a href="{{ route('admin.status.index') }}" style="font-size:13px; font-weight:700; color:var(--accent);">View full log →</a>
    </div>

    <table class="clean-table">
      <thead>
        <tr>
          <th>Run ID</th>
          <th>Started</th>
          <th>Postings</th>
          <th>Status</th>
        </tr>
      </thead>
      <tbody>
        {{-- Iterate over the 5 latest records in `$recentLogs` passed from `AdminController@dashboard` --}}
        @forelse ($recentLogs as $log)
          @php
            // Normalize status string to lowercase so badge class matching is case-insensitive
            $st = strtolower($log->status);
            // Pick green badge for 'completed' or 'success', coral badge for 'failed', or amber badge otherwise
            $pillClass = in_array($st, ['completed', 'success']) ? 'status-completed' : ($st === 'failed' ? 'status-failed' : 'status-pending');
          @endphp
          <tr>
            {{-- Primary key ID from `retrieval_logs` --}}
            <td><strong>#{{ $log->retrieval_log_id }}</strong></td>
            {{-- Formatted start timestamp --}}
            <td>{{ \Carbon\Carbon::parse($log->started_at)->format('d M Y, h:i A') }}</td>
            {{-- Number of job postings collected during this run --}}
            <td>{{ number_format($log->postings_retrieved) }}</td>
            {{-- Color-coded status pill --}}
            <td><span class="status-pill {{ $pillClass }}">{{ $log->status }}</span></td>
          </tr>
        @empty
          {{-- Fallback row displayed when the `retrieval_logs` table is empty --}}
          <tr>
            <td colspan="4" style="padding:28px 8px; color:var(--muted);">No retrieval logs recorded yet.</td>
          </tr>
        @endforelse
      </tbody>
    </table>
  </div>
@endsection