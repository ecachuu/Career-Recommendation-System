<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <title>@yield('title', 'CareerCompass')</title>

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@600;700;800&display=swap" rel="stylesheet">

  <style>
    :root {
      --bg: #f6f4ee;
      --surface: #ffffff;
      --subtle: #efece3;
      --ink: #182b27;
      --muted: #61736c;
      --accent: #225c51;
      --accent-soft: #e4efe9;
      --coral: #c96e56;
      --coral-soft: #f7e6e1;
      --border: #e2ddd1;
    }

    * { box-sizing: border-box; }
    body {
      margin: 0;
      background: var(--bg);
      color: var(--ink);
      font-family: "DM Sans", sans-serif;
      -webkit-font-smoothing: antialiased;
    }
    h1, h2, h3 { font-family: "Manrope", sans-serif; letter-spacing: -0.025em; margin: 0; }
    p { margin: 0; line-height: 1.6; }
    a { text-decoration: none; color: inherit; }
    button, input, select { font: inherit; }
    button { cursor: pointer; border: 0; }

    /* Full-Screen Left-Sidebar + Fluid Workspace Shell */
    .workspace-shell {
      display: grid;
      grid-template-columns: 270px minmax(0, 1fr);
      min-height: 100vh;
      width: 100%;
    }

    /* Left Navigation Rail */
    .sidebar {
      background: var(--ink);
      color: #f3f6f4;
      padding: 28px 20px;
      display: flex;
      flex-direction: column;
      justify-content: space-between;
      position: sticky;
      top: 0;
      height: 100vh;
      border-right: 1px solid rgba(255,255,255,0.08);
    }

    .brand {
      font: 800 20px "Manrope", sans-serif;
      display: flex;
      align-items: center;
      gap: 10px;
      color: #fff;
      padding: 4px 8px 22px;
      border-bottom: 1px solid rgba(255,255,255,0.1);
    }
    .brand-dot {
      width: 32px;
      height: 32px;
      border-radius: 10px;
      background: var(--coral);
      color: #fff;
      display: grid;
      place-items: center;
      font-size: 12px;
      font-weight: 800;
    }
    .brand em { font-style: normal; color: #f2a48f; }

    .nav-group { display: grid; gap: 6px; margin-top: 22px; }
    .nav-label {
      font-size: 11px;
      font-weight: 700;
      text-transform: uppercase;
      letter-spacing: 0.1em;
      color: #8ea39c;
      padding: 0 12px 6px;
    }

    .nav-link {
      display: flex;
      align-items: center;
      justify-content: space-between;
      padding: 12px 14px;
      border-radius: 12px;
      font-size: 14px;
      font-weight: 600;
      color: #cfe0da;
      transition: background 0.15s ease, color 0.15s ease;
    }
    .nav-link:hover { background: rgba(255,255,255,0.08); color: #fff; }
    .nav-link.active { background: var(--accent); color: #fff; }
    .nav-pill {
      font-size: 11px;
      font-weight: 700;
      padding: 2px 8px;
      border-radius: 999px;
      background: rgba(201, 110, 86, 0.25);
      color: #f7c3b4;
    }

    .sidebar-footer {
      border-top: 1px solid rgba(255,255,255,0.1);
      padding-top: 18px;
      display: grid;
      gap: 12px;
    }
    .user-chip {
      display: flex;
      align-items: center;
      gap: 11px;
      padding: 6px 8px;
    }
    .user-avatar {
      width: 36px;
      height: 36px;
      border-radius: 50%;
      background: var(--accent);
      color: #fff;
      display: grid;
      place-items: center;
      font: 800 14px "Manrope", sans-serif;
      flex-shrink: 0;
    }

    /* Full-Width Fluid Content Area */
    .workspace-main {
      width: 100%;
      padding: 36px 44px 72px;
    }

    /* Shared Buttons & Cards */
    .btn {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      gap: 8px;
      padding: 12px 22px;
      border-radius: 10px;
      font-weight: 700;
      font-size: 14px;
      transition: background 0.15s ease, opacity 0.15s ease;
    }
    .btn-primary { background: var(--accent); color: #fff; }
    .btn-primary:hover { background: #1a473e; }
    .btn-coral { background: var(--coral); color: #fff; }
    .btn-coral:hover { background: #b45c45; }
    .btn-outline { background: var(--surface); border: 1px solid var(--border); color: var(--ink); }
    .btn-outline:hover { background: var(--subtle); }
    .btn-danger { background: var(--coral-soft); color: #9c4a35; }
    .btn-danger:hover { background: #efd4cc; }

    .surface-card {
      background: var(--surface);
      border: 1px solid var(--border);
      border-radius: 18px;
      padding: 26px 28px;
    }

    .flash-success {
      background: var(--accent-soft);
      border: 1px solid #b5cfc1;
      color: var(--accent);
      padding: 14px 18px;
      border-radius: 12px;
      font-size: 14px;
      font-weight: 600;
      margin-bottom: 22px;
    }

    @media (max-width: 900px) {
      .workspace-shell { grid-template-columns: 1fr; }
      .sidebar { position: static; height: auto; }
      .workspace-main { padding: 24px 20px 60px; }
    }
  </style>
  @stack('styles')
</head>
<body>
  @php
    $navUser = Auth::user();
    $navUserId = $navUser->user_id ?? $navUser->id;

    // Check if the student has an unfinished 'in_progress' draft
    $activeDraft = \Illuminate\Support\Facades\DB::table('assessments')
        ->where('user_id', $navUserId)
        ->where('status', 'in_progress')
        ->orderByDesc('assessment_id')
        ->first();

    // Fetch ONLY the latest completed assessment (never a long history list)
    $latestCompleted = \Illuminate\Support\Facades\DB::table('assessments')
        ->where('user_id', $navUserId)
        ->where('status', 'completed')
        ->orderByDesc('completed_at')
        ->orderByDesc('assessment_id')
        ->first();
  @endphp

  <div class="workspace-shell">
    <!-- Persistent Left Sidebar -->
    <aside class="sidebar">
      <div>
        <a class="brand" href="{{ route('dashboard') }}">
          <span class="brand-dot">CC</span>
          <span>career<em>compass</em></span>
        </a>

        <div class="nav-group">
          @if ($navUser->user_role === 'admin')
            <div class="nav-label">Workspace</div>

            <a href="{{ route('admin.dashboard') }}" class="nav-link {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">
              <span>Dashboard</span>
            </a>

            <div class="nav-label" style="margin-top:16px;">System Management</div>

            <a href="{{ route('admin.schedule.index') }}" class="nav-link {{ request()->routeIs('admin.schedule.*') ? 'active' : '' }}">
              <span>Retrieval Schedule</span>
            </a>

            <a href="{{ route('admin.status.index') }}" class="nav-link {{ request()->routeIs('admin.status.*') ? 'active' : '' }}">
              <span>Retrieval Status</span>
            </a>

            <a href="{{ route('admin.postings.index') }}" class="nav-link {{ request()->routeIs('admin.postings.*') ? 'active' : '' }}">
              <span>Retrieved Job Postings</span>
            </a>

            <div class="nav-label" style="margin-top:16px;">Account</div>

            <a href="{{ route('profile.edit') }}" class="nav-link {{ request()->routeIs('profile.edit') ? 'active' : '' }}">
              <span>Account Settings</span>
            </a>
          @else
            <div class="nav-label">Workspace</div>

            <a href="{{ route('dashboard') }}" class="nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}">
              <span>Dashboard</span>
            </a>

            <a href="{{ $activeDraft ? route('assessments.create', ['draft' => $activeDraft->assessment_id]) : route('assessments.create') }}"
               class="nav-link {{ request()->routeIs('assessments.create') ? 'active' : '' }}">
              <span>{{ $activeDraft ? 'Continue Assessment' : 'Take Assessment' }}</span>
              @if ($activeDraft)
                <span class="nav-pill">Draft</span>
              @endif
            </a>

            @if ($latestCompleted)
              <a href="{{ route('results.show', $latestCompleted->assessment_id) }}"
                 class="nav-link {{ request()->routeIs('results.show') ? 'active' : '' }}">
                <span>Latest Result</span>
              </a>
            @endif

            <a href="{{ route('profile.edit') }}" class="nav-link {{ request()->routeIs('profile.edit') ? 'active' : '' }}">
              <span>Edit Profile</span>
            </a>
          @endif
        </div>
      </div>

      <div class="sidebar-footer">
        <div class="user-chip">
          <div class="user-avatar">{{ strtoupper(substr($navUser->name, 0, 1)) }}</div>
          <div style="min-width:0;">
            <div style="font-size:14px; font-weight:700; color:#fff; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">{{ $navUser->name }}</div>
            <div style="font-size:12px; color:#9bb0a9; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">{{ $navUser->email }}</div>
          </div>
        </div>

        <form method="POST" action="{{ route('logout') }}" style="margin:0;">
          @csrf
          <button type="submit" class="btn" style="width:100%; background:rgba(255,255,255,0.08); color:#f2c2b4; justify-content:center;">
            Log out
          </button>
        </form>
      </div>
    </aside>

    <!-- Full-Width Right Workspace -->
    <main class="workspace-main">
      @if ($message = Session::get('success'))
        <div class="flash-success">{{ $message }}</div>
      @endif

      @yield('content')
    </main>
  </div>
  @stack('scripts')
</body>
</html>