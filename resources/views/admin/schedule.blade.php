@extends('layouts.template')

@section('title', 'Retrieval Schedule — CareerCompass')

@section('content')
  <style>
    /* Status banner whose left accent bar switches between green (scheduled/upcoming) and coral (inactive/completed) */
    .schedule-banner {
      background: var(--surface);
      border: 1px solid var(--border);
      border-left: 5px solid {{ $nextRun ? 'var(--accent)' : 'var(--coral)' }};
      border-radius: 16px;
      padding: 24px 28px;
      display: flex;
      justify-content: space-between;
      align-items: center;
      flex-wrap: wrap;
      gap: 16px;
      margin-bottom: 28px;
    }
    /* 3-column input grid for Date, Time, and Frequency */
    .form-grid {
      display: grid;
      grid-template-columns: repeat(3, minmax(0, 1fr));
      gap: 18px;
      margin-bottom: 18px;
    }
    .field label {
      display: block;
      font-size: 13px;
      font-weight: 700;
      margin-bottom: 6px;
    }
    .field input, .field select {
      width: 100%;
      padding: 11px 14px;
      border: 1px solid #cfc9bc;
      border-radius: 10px;
      background: var(--bg);
      color: var(--ink);
    }
    .field input:focus, .field select:focus {
      outline: none;
      border-color: var(--accent);
      background: #fff;
    }
    .clean-table {
      width: 100%;
      border-collapse: collapse;
      margin-top: 12px;
      font-size: 14px;
    }
    .clean-table th {
      text-align: left;
      font-size: 11px;
      text-transform: uppercase;
      letter-spacing: 0.08em;
      color: var(--muted);
      padding: 10px 8px;
      border-bottom: 1px solid var(--border);
    }
    .clean-table td {
      padding: 13px 8px;
      border-bottom: 1px solid var(--border);
    }
    @media (max-width: 820px) {
      .form-grid { grid-template-columns: 1fr; }
    }
  </style>

  {{-- Page Header --}}
  <div style="padding-bottom:22px; border-bottom:1px solid var(--border); margin-bottom:26px;">
    <div style="font-size:12px; font-weight:800; letter-spacing:0.08em; text-transform:uppercase; color:var(--coral); margin-bottom:6px;">
      Manage System
    </div>
    <h1 style="font-size:clamp(28px, 3vw, 36px);">Retrieval Schedule</h1>
    <p style="font-size:15px; color:var(--muted); margin-top:4px;">
      Configure when CareerCompass automatically fetches new job postings.
    </p>
  </div>

  {{-- Display validation errors (e.g., choosing a past date) --}}
  @if ($errors->any())
    <div style="background:var(--coral-soft); color:#9c4a35; padding:14px 18px; border-radius:12px; margin-bottom:20px; font-size:13px;">
      @foreach ($errors->all() as $err)
        <div>{{ $err }}</div>
      @endforeach
    </div>
  @endif

  {{-- Current Schedule Summary Banner --}}
  <div class="schedule-banner">
    <div>
      <div style="font-size:11px; font-weight:800; text-transform:uppercase; letter-spacing:0.08em; color:var(--muted); margin-bottom:4px;">
        Current Schedule
      </div>
      @if ($currentSchedule && $nextRun)
        {{-- Shows the next scheduled date & time whether it is recurring OR a single upcoming one-time run --}}
        <div style="font:800 22px 'Manrope', sans-serif;">{{ $nextRun->format('d F Y · h:i A') }}</div>
        <div style="font-size:13px; color:var(--muted); margin-top:2px;">
          {{ $currentSchedule->is_active
              ? 'Repeats ' . ($currentSchedule->frequency_days == 1 ? 'every day' : 'every 7 days (weekly)')
              : 'One-time retrieval (will stop automatically after this run)' }}
        </div>
      @elseif ($currentSchedule)
        {{-- Shown after a one-time scheduled retrieval date has already passed --}}
        <div style="font:800 22px 'Manrope', sans-serif; color:var(--coral);">One-time retrieval completed</div>
        <div style="font-size:13px; color:var(--muted); margin-top:2px;">
          Last run was scheduled for {{ \Carbon\Carbon::parse($currentSchedule->start_datetime)->format('d F Y · h:i A') }}. Set a new schedule below.
        </div>
      @else
        <div style="font:800 20px 'Manrope', sans-serif;">No schedule configured yet</div>
        <div style="font-size:13px; color:var(--muted); margin-top:2px;">Set your start date, time, and frequency below.</div>
      @endif
    </div>

    {{-- Recurring / One-Time / Inactive Status Pill --}}
    <span style="font-size:12px; font-weight:700; padding:6px 14px; border-radius:999px; background:{{ $nextRun ? 'var(--accent-soft)' : 'var(--coral-soft)' }}; color:{{ $nextRun ? 'var(--accent)' : '#9c4a35' }};">
      {{ $nextRun ? ($currentSchedule->is_active ? 'Recurring' : 'One-Time') : 'Inactive' }}
    </span>
  </div>

  {{-- Schedule Update Form Card --}}
  <div class="surface-card" style="margin-bottom:32px;">
    <h2 style="font-size:20px; margin-bottom:4px;">Update Retrieval Schedule</h2>
    <p style="font-size:13px; color:var(--muted); margin-bottom:20px;">
      Changes take effect immediately for the background scheduler.
    </p>

    {{-- Pre-fill form fields using old() validation input first, falling back to the current DB row --}}
    @php
      $defaultDate = old('start_date', $currentSchedule ? \Carbon\Carbon::parse($currentSchedule->start_datetime)->format('Y-m-d') : now()->addDay()->format('Y-m-d'));
      $defaultTime = old('retrieval_time', $currentSchedule ? \Carbon\Carbon::parse($currentSchedule->start_datetime)->format('H:i') : '09:30');
      $defaultFreq = old('frequency_days', $currentSchedule->frequency_days ?? 7);
      $defaultActive = old('is_active', $currentSchedule ? (bool) $currentSchedule->is_active : true);
    @endphp

    <form method="POST" action="{{ route('admin.schedule.store') }}">
      {{-- Laravel CSRF protection token required for all POST forms --}}
      @csrf
      <div class="form-grid">
        <div class="field">
          <label for="start_date">Start Date</label>
          <input type="date" id="start_date" name="start_date" value="{{ $defaultDate }}" required>
        </div>

        <div class="field">
          <label for="retrieval_time">Retrieval Time</label>
          <input type="time" id="retrieval_time" name="retrieval_time" value="{{ $defaultTime }}" required>
        </div>

        <div class="field">
          <label for="frequency_days">Repeat Interval</label>
          <select id="frequency_days" name="frequency_days">
            <option value="1" {{ (int) $defaultFreq === 1 ? 'selected' : '' }}>Every Day (1 day)</option>
            <option value="7" {{ (int) $defaultFreq === 7 ? 'selected' : '' }}>Every Week (7 days)</option>
          </select>
        </div>
      </div>

      {{-- Recurring vs. One-Time Toggle Checkbox --}}
      <label style="display:flex; align-items:center; gap:12px; padding:14px 16px; border-radius:12px; background:var(--subtle); cursor:pointer;">
        <input type="checkbox" name="is_active" value="1" {{ $defaultActive ? 'checked' : '' }} style="width:17px; height:17px; accent-color:var(--accent);">
        <div>
          <strong style="font-size:14px; display:block;">Enable recurring retrieval</strong>
          <span style="font-size:12px; color:var(--muted);">Uncheck to run only once on the selected start date and time, then stop automatically.</span>
        </div>
      </label>

      <div style="display:flex; justify-content:flex-end; gap:10px; margin-top:20px;">
        <a href="{{ route('admin.dashboard') }}" class="btn btn-outline">Cancel</a>
        <button type="submit" class="btn btn-primary">Save Schedule</button>
      </div>
    </form>
  </div>

  {{-- Recent Schedule Audit History Table --}}
  <div>
    <h2 style="font-size:19px; margin-bottom:4px;">Recent Schedule Changes</h2>
    <p style="font-size:13px; color:var(--muted);">Audit log of schedule updates saved by administrators.</p>

    <table class="clean-table">
      <thead>
        <tr>
          <th>Updated At</th>
          <th>Start Date & Time</th>
          <th>Frequency</th>
          <th>Mode</th>
        </tr>
      </thead>
      <tbody>
        @forelse ($scheduleHistory as $row)
          <tr>
            <td>{{ \Carbon\Carbon::parse($row->updated_at)->format('d M Y, h:i A') }}</td>
            <td>{{ \Carbon\Carbon::parse($row->start_datetime)->format('d M Y, h:i A') }}</td>
            <td>{{ $row->is_active ? ($row->frequency_days == 1 ? 'Daily' : 'Weekly (7 days)') : 'Once only' }}</td>
            <td>
              <span style="font-size:11px; font-weight:700; padding:3px 10px; border-radius:999px; background:{{ $row->is_active ? 'var(--accent-soft)' : 'var(--subtle)' }}; color:{{ $row->is_active ? 'var(--accent)' : 'var(--muted)' }};">
                {{ $row->is_active ? 'Recurring' : 'One-Time' }}
              </span>
            </td>
          </tr>
        @empty
          <tr>
            <td colspan="4" style="padding:24px 8px; color:var(--muted);">No schedule history recorded yet.</td>
          </tr>
        @endforelse
      </tbody>
    </table>
  </div>
@endsection