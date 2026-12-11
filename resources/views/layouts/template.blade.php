<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

{{-- Generates a unique security token per logged-in session so Laravel accepts POST/DELETE requests --}}
<meta name="csrf-token" content="{{ csrf_token() }}">

{{-- @yield('title', 'CareerCompass') creates a placeholder slot for the browser tab title.
     If a child page defines @section('title', 'My Assessments'), that text appears here.
     Otherwise, it falls back to the default 'CareerCompass'. --}}
<title>@yield('title', 'CareerCompass')</title>

{{-- Loads Google Fonts (Manrope for headings, DM Sans for body text) --}}
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@600;700;800&display=swap" rel="stylesheet">

<style>
  /* CSS Variables (--bg, --accent, etc.) define your color theme in one place.
     Whenever you write var(--accent), CSS automatically uses #225c51 (deep forest green). */
  :root {
    --bg: #f6f4ee;          /* Warm off-white page background */
    --surface: #ffffff;     /* Pure white card background */
    --subtle: #f3f1ea;      /* Soft beige tint for secondary boxes */
    --ink: #1d322e;         /* Dark charcoal-green primary text */
    --muted: #64756e;       /* Muted grey-green secondary text */
    --accent: #225c51;      /* Primary brand green for buttons & highlights */
    --accent-soft: #e4efe9; /* Light mint tint for badges & success alerts */
    --coral: #c96e56;       /* Warm coral accent for the logo dot/em */
    --border: #e3dfd4;      /* Subtle card border color */
  }

  /* Reset default browser spacing so padding doesn't break card widths */
  * { box-sizing: border-box; }
  body { margin: 0; background: var(--bg); color: var(--ink); font-family: "DM Sans", sans-serif; -webkit-font-smoothing: antialiased; }
  h1, h2, h3 { font-family: "Manrope", sans-serif; letter-spacing: -0.025em; margin: 0; }
  p { margin: 0; line-height: 1.6; }
  a { text-decoration: none; }
  button { font: inherit; cursor: pointer; }

  /* Sticky top bar containing the CareerCompass logo and navigation buttons */
  .topbar { background: var(--surface); border-bottom: 1px solid var(--border); }
  .topbar-inner { max-width: 960px; margin: 0 auto; height: 64px; padding: 0 24px; display: flex; align-items: center; justify-content: space-between; }
  .brand { font: 800 19px "Manrope", sans-serif; display: flex; align-items: center; gap: 9px; color: var(--ink); }
  .brand-dot { width: 28px; height: 28px; border-radius: 50%; background: var(--ink); color: #fff; display: grid; place-items: center; font-size: 11px; }
  .brand em { font-style: normal; color: var(--coral); }

  /* Centers all page content inside a max-width 900px column */
  .main { max-width: 900px; margin: 0 auto; padding: 36px 20px 88px; }

  /* Reusable button styles (.btn-primary = green, .btn-outline = white with border, .btn-danger = soft red) */
  .btn { display: inline-flex; align-items: center; gap: 8px; padding: 10px 18px; border-radius: 10px; font-weight: 700; font-size: 13px; border: 0; }
  .btn-primary { background: var(--accent); color: #fff; }
  .btn-outline { background: var(--surface); border: 1px solid var(--border); color: var(--ink); }
  .btn-danger { background: #f7e6e1; color: #9c4a35; }

  /* Flash message banner shown when controller redirects with ->with('success', '...') */
  .flash-success { background: var(--accent-soft); color: var(--accent); padding: 13px 18px; border-radius: 12px; font-size: 14px; font-weight: 600; margin-bottom: 22px; }
  .page-head { display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 14px; margin-bottom: 24px; }

  /* Card layout for past assessment rows in table.blade.php */
  .history-list { display: grid; gap: 14px; }
  .history-card {
    background: var(--surface);
    border: 1px solid var(--border);
    border-radius: 16px;
    padding: 22px 24px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 16px;
  }
  .primary-line { font-size: 18px; font-weight: 700; margin: 4px 0 6px; }
  .alt-line { font-size: 13px; color: var(--muted); }
  .actions { display: flex; gap: 8px; align-items: center; }
</style>

{{-- @stack('styles') is an empty hook where child views (like show.blade.php) can inject extra <style> tags --}}
@stack('styles')
</head>
<body>

<header class="topbar">
  <div class="topbar-inner">
    {{-- route('dashboard') asks Laravel's routes/web.php for the URL named 'dashboard' (/dashboard) --}}
    <a class="brand" href="{{ route('dashboard') }}"><span class="brand-dot">CC</span><span>career<em>compass</em></span></a>
    <div style="display:flex; gap:10px;">
      <a href="{{ route('dashboard') }}" class="btn btn-outline">Dashboard</a>
      {{-- Links to AssessmentController@index (GET /assessments) --}}
      <a href="{{ route('assessments.index') }}" class="btn btn-outline">My Assessments</a>
      {{-- Links to AssessmentController@create (GET /assessments/create) --}}
      <a href="{{ route('assessments.create') }}" class="btn btn-primary">+ New Assessment</a>
    </div>
  </div>
</header>

<main class="main">
  {{-- @yield('content') is the main slot replaced by @section('content') in index.blade.php or show.blade.php --}}
  @yield('content')
</main>

</body>
</html>