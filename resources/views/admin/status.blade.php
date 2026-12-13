@extends('layouts.template')

@section('title', 'Retrieval Status — CareerCompass')

@section('content')
  <style>
    /* Horizontal toolbar holding search input, status dropdown, and record count */
    .filter-bar {
      display: flex;
      justify-content: space-between;
      align-items: center;
      flex-wrap: wrap;
      gap: 12px;
      margin: 24px 0 18px;
    }
    .filter-bar input, .filter-bar select {
      padding: 10px 14px;
      border: 1px solid #cfc9bc;
      border-radius: 10px;
      background: var(--surface);
      font-size: 14px;
    }
    /* Rounded white table container */
    .clean-table {
      width: 100%;
      border-collapse: collapse;
      background: var(--surface);
      border: 1px solid var(--border);
      border-radius: 16px;
      overflow: hidden;
      font-size: 14px;
    }
    .clean-table th {
      text-align: left;
      font-size: 11px;
      text-transform: uppercase;
      letter-spacing: 0.08em;
      color: var(--muted);
      padding: 14px 16px;
      background: var(--subtle);
      border-bottom: 1px solid var(--border);
    }
    .clean-table td {
      padding: 15px 16px;
      border-bottom: 1px solid var(--border);
    }
    .clean-table tr:last-child td { border-bottom: 0; }
    .status-pill {
      display: inline-block;
      font-size: 11px;
      font-weight: 700;
      padding: 4px 10px;
      border-radius: 999px;
      text-transform: capitalize;
    }
    .status-completed { background: var(--accent-soft); color: var(--accent); }
    .status-failed    { background: var(--coral-soft); color: #9c4a35; }
    .status-pending   { background: #fdf0dc; color: #9a5b13; }

    /* Fullscreen dark backdrop + centered dialog box for inspecting log details */
    .modal-bg {
      position: fixed;
      inset: 0;
      background: rgba(24, 43, 39, 0.55);
      display: none;
      place-items: center;
      padding: 20px;
      z-index: 50;
    }
    .modal-bg.open { display: grid; }
    .modal-sheet {
      background: var(--surface);
      border-radius: 18px;
      padding: 28px;
      width: min(560px, 100%);
      border: 1px solid var(--border);
    }

    /* Constrain Laravel's pagination SVGs & style pagination links without Tailwind */
    .pager nav { display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px; }
    .pager svg { width: 16px; height: 16px; display: inline-block; vertical-align: middle; }
    .pager p { font-size: 13px; color: var(--muted); }
    .pager a, .pager span[aria-current="page"] span, .pager span[aria-disabled="true"] span {
    display: inline-flex; align-items: center; justify-content: center;
    padding: 6px 12px; border: 1px solid var(--border); border-radius: 8px;
    font-size: 13px; background: var(--surface); margin: 0 2px;
    }
    .pager span[aria-current="page"] span {
    background: var(--accent); color: #fff; border-color: var(--accent); font-weight: 700;
    }
    .pager > nav > div:first-child { display: none; } /* Hide duplicate mobile Previous/Next row */
  </style>

  {{-- Page Header --}}
  <div style="padding-bottom:22px; border-bottom:1px solid var(--border);">
    <div style="font-size:12px; font-weight:800; letter-spacing:0.08em; text-transform:uppercase; color:var(--coral); margin-bottom:6px;">
      Monitor Activity
    </div>
    <h1 style="font-size:clamp(28px, 3vw, 36px);">Retrieval Status</h1>
    <p style="font-size:15px; color:var(--muted); margin-top:4px;">
      Inspect job-posting retrieval runs and view error diagnostics.
    </p>
  </div>

  {{-- GET Filter Form: submits query parameters (?search=...&status=...) to `AdminController@status` --}}
  <form method="GET" action="{{ route('admin.status.index') }}" class="filter-bar">
    <div style="display:flex; gap:10px; flex-wrap:wrap;">
      <input type="text" name="search" value="{{ request('search') }}" placeholder="Search run ID, date, or error..." style="min-width:260px;">
      <select name="status" onchange="this.form.submit()">
        <option value="all" {{ request('status', 'all') === 'all' ? 'selected' : '' }}>All statuses</option>
        <option value="completed" {{ request('status') === 'completed' ? 'selected' : '' }}>Completed</option>
        <option value="failed" {{ request('status') === 'failed' ? 'selected' : '' }}>Failed</option>
        <option value="in_progress" {{ request('status') === 'in_progress' ? 'selected' : '' }}>In progress</option>
      </select>
      <button type="submit" class="btn btn-primary" style="padding:10px 18px;">Filter</button>
      @if (request()->filled('search') || (request()->filled('status') && request('status') !== 'all'))
        <a href="{{ route('admin.status.index') }}" class="btn btn-outline" style="padding:10px 16px;">Reset</a>
      @endif
    </div>
    <span style="font-size:13px; color:var(--muted);">{{ $logs->total() }} retrieval records</span>
  </form>

  {{-- Paginated Retrieval Logs Table --}}
  <table class="clean-table">
    <thead>
      <tr>
        <th>Log ID</th>
        <th>Started At</th>
        <th>Completed At</th>
        <th>Postings Retrieved</th>
        <th>Status</th>
        <th></th>
      </tr>
    </thead>
    <tbody>
        @forelse ($logs as $log)
        @php
          $st = strtolower($log->status);
          // Pick green badge for 'completed' or 'success', coral badge for 'failed', or amber badge otherwise
          $pillClass = in_array($st, ['completed', 'success']) ? 'status-completed' : ($st === 'failed' ? 'status-failed' : 'status-pending');
        @endphp
        <tr>
          <td><strong>#{{ $log->retrieval_log_id }}</strong></td>
          <td>{{ \Carbon\Carbon::parse($log->started_at)->format('d M Y, h:i A') }}</td>
          <td>{{ $log->completed_at ? \Carbon\Carbon::parse($log->completed_at)->format('d M Y, h:i A') : '—' }}</td>
          <td>{{ number_format($log->postings_retrieved) }}</td>
          <td><span class="status-pill {{ $pillClass }}">{{ $log->status }}</span></td>
          <td style="text-align:right;">
            {{-- Stores row values in HTML `data-*` attributes so `openLogModal(this)` opens instantly with zero extra AJAX calls --}}
            <button type="button"
                    style="background:none; color:var(--accent); font-weight:700; font-size:13px;"
                    data-id="#{{ $log->retrieval_log_id }}"
                    data-status="{{ $log->status }}"
                    data-started="{{ \Carbon\Carbon::parse($log->started_at)->format('d M Y, h:i A') }}"
                    data-completed="{{ $log->completed_at ? \Carbon\Carbon::parse($log->completed_at)->format('d M Y, h:i A') : 'Not completed' }}"
                    data-count="{{ number_format($log->postings_retrieved) }}"
                    data-error="{{ $log->error_message ?? 'No errors reported. Retrieval completed normally.' }}"
                    onclick="openLogModal(this)">
              Details →
            </button>
          </td>
        </tr>
      @empty
        <tr>
          <td colspan="6" style="padding:32px 16px; text-align:center; color:var(--muted);">No retrieval logs found.</td>
        </tr>
      @endforelse
    </tbody>
  </table>

  {{-- Laravel Pagination Links --}}
  <div class="pager" style="margin-top:18px;">
    {{ $logs->links() }}
  </div>

  {{-- Modal Dialog for Viewing Single Retrieval Log Diagnostics --}}
  <div id="logModal" class="modal-bg" onclick="if(event.target===this)this.classList.remove('open')">
    <div class="modal-sheet">
      <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:18px;">
        <h3 style="font-size:20px;">Retrieval Run <span id="mLogId"></span></h3>
        <button type="button" onclick="document.getElementById('logModal').classList.remove('open')" style="background:var(--subtle); width:32px; height:32px; border-radius:50%; font-size:18px;">×</button>
      </div>

      <div style="display:grid; grid-template-columns:1fr 1fr; gap:12px; margin-bottom:16px;">
        <div style="background:var(--subtle); padding:12px 14px; border-radius:10px;">
          <div style="font-size:11px; color:var(--muted); text-transform:uppercase;">Status</div>
          <strong id="mLogStatus" style="font-size:14px;"></strong>
        </div>
        <div style="background:var(--subtle); padding:12px 14px; border-radius:10px;">
          <div style="font-size:11px; color:var(--muted); text-transform:uppercase;">Postings Retrieved</div>
          <strong id="mLogCount" style="font-size:14px;"></strong>
        </div>
        <div style="background:var(--subtle); padding:12px 14px; border-radius:10px;">
          <div style="font-size:11px; color:var(--muted); text-transform:uppercase;">Started At</div>
          <strong id="mLogStarted" style="font-size:14px;"></strong>
        </div>
        <div style="background:var(--subtle); padding:12px 14px; border-radius:10px;">
          <div style="font-size:11px; color:var(--muted); text-transform:uppercase;">Completed At</div>
          <strong id="mLogCompleted" style="font-size:14px;"></strong>
        </div>
      </div>

      <div style="background:var(--bg); border:1px solid var(--border); padding:14px 16px; border-radius:12px; font-size:13px;">
        <strong style="display:block; margin-bottom:4px;">Diagnostic Note</strong>
        <span id="mLogError" style="color:var(--muted);"></span>
      </div>
    </div>
  </div>

  <script>
    // Populates the modal fields from the clicked button's `data-*` attributes and displays the modal
    function openLogModal(btn) {
      document.getElementById('mLogId').textContent        = btn.dataset.id;
      document.getElementById('mLogStatus').textContent    = btn.dataset.status;
      document.getElementById('mLogCount').textContent     = btn.dataset.count;
      document.getElementById('mLogStarted').textContent   = btn.dataset.started;
      document.getElementById('mLogCompleted').textContent = btn.dataset.completed;
      document.getElementById('mLogError').textContent     = btn.dataset.error;
      document.getElementById('logModal').classList.add('open');
    }
  </script>
@endsection