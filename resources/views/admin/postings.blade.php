@extends('layouts.template')

@section('title', 'Retrieved Job Postings — CareerCompass')

@section('content')
  <style>
    /* Horizontal toolbar holding search input, city dropdown, and total count */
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
      vertical-align: middle;
    }
    .clean-table tr:last-child td { border-bottom: 0; }

    /* Modal overlay & scrollable sheet for viewing long job descriptions */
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
      width: min(640px, 100%);
      max-height: 85vh;
      overflow-y: auto;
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
      Job Market Data
    </div>
    <h1 style="font-size:clamp(28px, 3vw, 36px);">Retrieved Job Postings</h1>
    <p style="font-size:15px; color:var(--muted); margin-top:4px;">
      Browse and filter job listings collected from JSearch API.
    </p>
  </div>

  {{-- GET Search & Posted Date Filter Bar --}}
  <form method="GET" action="{{ route('admin.postings.index') }}" class="filter-bar">
    <div style="display:flex; gap:10px; flex-wrap:wrap;">
      <input type="text" name="search" value="{{ request('search') }}" placeholder="Search job title, employer, or city..." style="min-width:280px;">
      <select name="posted" onchange="this.form.submit()">
        <option value="all" {{ request('posted', 'all') === 'all' ? 'selected' : '' }}>All posted dates</option>
        <option value="today" {{ request('posted') === 'today' ? 'selected' : '' }}>Posted today</option>
        <option value="3days" {{ request('posted') === '3days' ? 'selected' : '' }}>Last 3 days</option>
        <option value="7days" {{ request('posted') === '7days' ? 'selected' : '' }}>Last 7 days</option>
        <option value="30days" {{ request('posted') === '30days' ? 'selected' : '' }}>Last 30 days</option>
        <option value="unknown" {{ request('posted') === 'unknown' ? 'selected' : '' }}>Not specified</option>
      </select>
      <button type="submit" class="btn btn-primary" style="padding:10px 18px;">Search</button>
      @if (request()->filled('search') || (request()->filled('posted') && request('posted') !== 'all'))
        <a href="{{ route('admin.postings.index') }}" class="btn btn-outline" style="padding:10px 16px;">Reset</a>
      @endif
    </div>
    <span style="font-size:13px; color:var(--muted);">Showing {{ $postings->count() }} of {{ number_format($postings->total()) }} postings</span>
  </form>

  {{-- Paginated Job Postings Table --}}
  <table class="clean-table">
    <thead>
      <tr>
        <th>Job Title</th>
        <th>Employer</th>
        <th>Location</th>
        <th>Posted At</th>
        <th>Retrieved At</th>
        <th></th>
      </tr>
    </thead>
    <tbody>
      @forelse ($postings as $job)
        <tr>
          <td><strong>{{ $job->job_title }}</strong></td>
          <td>{{ $job->job_employer ?? '—' }}</td>
          {{-- Joins non-empty `job_city` and `job_country` with a comma, or shows '—' if both are null --}}
          <td>{{ collect([$job->job_city, $job->job_country])->filter()->implode(', ') ?: '—' }}</td>
          <td>{{ $job->posted_at ? \Carbon\Carbon::parse($job->posted_at)->format('d M Y') : '—' }}</td>
          <td>{{ \Carbon\Carbon::parse($job->retrieved_at)->format('d M Y') }}</td>
          <td style="text-align:right; white-space:nowrap;">
            {{-- Passes posting metadata & stripped description excerpt to `openJobModal(this)` --}}
            <button type="button"
                    style="background:none; color:var(--accent); font-weight:700; font-size:13px;"
                    data-title="{{ $job->job_title }}"
                    data-employer="{{ $job->job_employer ?? 'Not specified' }}"
                    data-location="{{ collect([$job->job_city, $job->job_country])->filter()->implode(', ') ?: 'Not specified' }}"
                    data-posted="{{ $job->posted_at ? \Carbon\Carbon::parse($job->posted_at)->format('d M Y') : 'Not specified' }}"
                    data-retrieved="{{ \Carbon\Carbon::parse($job->retrieved_at)->format('d M Y, h:i A') }}"
                    data-link="{{ $job->job_apply_link ?? '' }}"
                    data-desc="{{ \Illuminate\Support\Str::limit(strip_tags($job->job_description ?? 'No description available.'), 900) }}"
                    onclick="openJobModal(this)">
              Details →
            </button>
          </td>
        </tr>
      @empty
        <tr>
          <td colspan="6" style="padding:32px 16px; text-align:center; color:var(--muted);">No job postings match your filter.</td>
        </tr>
      @endforelse
    </tbody>
  </table>

  {{-- Laravel Pagination Links --}}
  <div class="pager" style="margin-top:18px;">
        {{ $postings->links() }}
  </div>

  {{-- Job Posting Detail Modal --}}
  <div id="jobModal" class="modal-bg" onclick="if(event.target===this)this.classList.remove('open')">
    <div class="modal-sheet">
      <div style="display:flex; justify-content:space-between; align-items:flex-start; gap:12px; margin-bottom:18px;">
        <div>
          <div style="font-size:11px; font-weight:800; text-transform:uppercase; letter-spacing:0.08em; color:var(--coral);">Collected Job Posting</div>
          <h3 id="mJobTitle" style="font-size:22px; margin-top:4px;"></h3>
        </div>
        <button type="button" onclick="document.getElementById('jobModal').classList.remove('open')" style="background:var(--subtle); width:32px; height:32px; border-radius:50%; font-size:18px; flex-shrink:0;">×</button>
      </div>

      <div style="display:grid; grid-template-columns:1fr 1fr; gap:12px; margin-bottom:16px;">
        <div style="background:var(--subtle); padding:12px 14px; border-radius:10px;">
          <div style="font-size:11px; color:var(--muted); text-transform:uppercase;">Employer</div>
          <strong id="mJobEmployer" style="font-size:14px;"></strong>
        </div>
        <div style="background:var(--subtle); padding:12px 14px; border-radius:10px;">
          <div style="font-size:11px; color:var(--muted); text-transform:uppercase;">Location</div>
          <strong id="mJobLocation" style="font-size:14px;"></strong>
        </div>
        <div style="background:var(--subtle); padding:12px 14px; border-radius:10px;">
          <div style="font-size:11px; color:var(--muted); text-transform:uppercase;">Posted Date</div>
          <strong id="mJobPosted" style="font-size:14px;"></strong>
        </div>
        <div style="background:var(--subtle); padding:12px 14px; border-radius:10px;">
          <div style="font-size:11px; color:var(--muted); text-transform:uppercase;">Retrieved At</div>
          <strong id="mJobRetrieved" style="font-size:14px;"></strong>
        </div>
      </div>

      <div style="background:var(--bg); border:1px solid var(--border); padding:14px 16px; border-radius:12px; font-size:13px; line-height:1.6;">
        <strong style="display:block; margin-bottom:6px;">Job Description Excerpt</strong>
        <span id="mJobDesc" style="color:var(--muted); white-space:pre-line;"></span>
      </div>

      {{-- External Apply Link button (only shown when `job_apply_link` is present) --}}
      <div id="mJobLinkWrap" style="margin-top:16px; text-align:right; display:none;">
        <a id="mJobLink" href="#" target="_blank" rel="noopener" class="btn btn-primary">Open Original Listing →</a>
      </div>
    </div>
  </div>

  <script>
    // Fills the job detail modal with the clicked row's data attributes and opens it
    function openJobModal(btn) {
      document.getElementById('mJobTitle').textContent     = btn.dataset.title;
      document.getElementById('mJobEmployer').textContent  = btn.dataset.employer;
      document.getElementById('mJobLocation').textContent  = btn.dataset.location;
      document.getElementById('mJobPosted').textContent    = btn.dataset.posted;
      document.getElementById('mJobRetrieved').textContent = btn.dataset.retrieved;
      document.getElementById('mJobDesc').textContent      = btn.dataset.desc;

      const linkWrap = document.getElementById('mJobLinkWrap');
      const linkEl   = document.getElementById('mJobLink');
      if (btn.dataset.link) {
        linkEl.href = btn.dataset.link;
        linkWrap.style.display = 'block';
      } else {
        linkWrap.style.display = 'none';
      }

      document.getElementById('jobModal').classList.add('open');
    }
  </script>
@endsection