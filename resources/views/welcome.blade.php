<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>CareerCompass</title>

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
    h1, h2, h3 { font-family: "Manrope", sans-serif; letter-spacing: -0.03em; margin: 0; }
    p { margin: 0; line-height: 1.6; }
    a { text-decoration: none; color: inherit; }

    /* Top Header */
    .nav-bar {
      max-width: 1240px;
      margin: 0 auto;
      padding: 24px 36px;
      display: flex;
      justify-content: space-between;
      align-items: center;
    }
    .brand {
      font: 800 20px "Manrope", sans-serif;
      display: flex;
      align-items: center;
      gap: 10px;
      color: var(--ink);
    }
    .brand-dot {
      width: 32px;
      height: 32px;
      border-radius: 10px;
      background: var(--ink);
      color: #fff;
      display: grid;
      place-items: center;
      font-size: 12px;
      font-weight: 800;
    }
    .brand em { font-style: normal; color: var(--coral); }

    .btn {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      gap: 8px;
      padding: 12px 22px;
      border-radius: 999px;
      font-weight: 700;
      font-size: 14px;
      transition: background 0.15s ease, transform 0.15s ease;
    }
    .btn-primary { background: var(--accent); color: #fff; }
    .btn-primary:hover { background: #1a473e; }
    .btn-outline { background: var(--surface); border: 1px solid var(--border); color: var(--ink); }
    .btn-outline:hover { background: var(--subtle); }

    /* Asymmetric Editorial Split */
    .hero-wrap {
      max-width: 1240px;
      margin: 0 auto;
      padding: 44px 36px 80px;
      display: grid;
      grid-template-columns: minmax(0, 1.3fr) minmax(320px, 0.9fr);
      gap: 56px;
      align-items: center;
    }
    .kicker {
      font-size: 12px;
      font-weight: 800;
      text-transform: uppercase;
      letter-spacing: 0.12em;
      color: var(--coral);
      margin-bottom: 14px;
    }
    .hero-headline {
      font-size: clamp(38px, 4.8vw, 60px);
      line-height: 1.06;
      color: var(--ink);
      margin-bottom: 20px;
    }
    .hero-sub {
      font-size: 17px;
      color: var(--muted);
      max-width: 52ch;
      margin-bottom: 30px;
    }

    /* Right Side: Clean Domain Index Sheet */
    .domain-sheet {
      background: var(--surface);
      border: 1px solid var(--border);
      border-radius: 20px;
      padding: 30px 32px;
    }
    .domain-row {
      display: flex;
      justify-content: space-between;
      align-items: center;
      padding: 14px 0;
      border-bottom: 1px solid var(--border);
    }
    .domain-row:last-child { border-bottom: 0; padding-bottom: 0; }
    .domain-pill {
      font-size: 11px;
      font-weight: 700;
      padding: 4px 11px;
      border-radius: 999px;
      white-space: nowrap;
    }

    /* Malaysian IT Job Market Section */
    .market-band {
      background: #1f4f47;
      color: #ffffff;
      padding: 72px 0;
    }
    .market-inner {
      max-width: 1240px;
      margin: 0 auto;
      padding: 0 36px;
    }
    .market-eyebrow {
      font-size: 11px;
      font-weight: 700;
      letter-spacing: 0.16em;
      text-transform: uppercase;
      color: #f0c5ad;
      margin-bottom: 10px;
    }
    .market-title {
      font-size: clamp(30px, 3.8vw, 42px);
      line-height: 1.12;
      color: #ffffff;
      max-width: 560px;
      margin-bottom: 14px;
    }
    .market-sub {
      font-size: 15.5px;
      color: #d5e4dc;
      max-width: 620px;
      margin-bottom: 36px;
    }
    .market-grid {
      display: grid;
      grid-template-columns: repeat(3, minmax(0, 1fr));
      gap: 18px;
    }
    .market-card {
      background: rgba(255, 255, 255, 0.07);
      border: 1px solid rgba(255, 255, 255, 0.15);
      border-radius: 20px;
      padding: 26px 24px;
    }
    .market-step {
      font-size: 11px;
      font-weight: 700;
      letter-spacing: 0.14em;
      text-transform: uppercase;
      color: #f0c5ad;
      margin-bottom: 12px;
    }
    .market-card h3 {
      font-size: 19px;
      color: #ffffff;
      margin-bottom: 8px;
    }
    .market-card p {
      font-size: 14px;
      color: #d9e6df;
    }

    /* Bottom Quiet Strip */
    .footer-strip {
      max-width: 1240px;
      margin: 0 auto;
      padding: 24px 36px 40px;
      display: flex;
      justify-content: space-between;
      flex-wrap: wrap;
      gap: 14px;
      font-size: 13px;
      color: var(--muted);
    }

    @media (max-width: 920px) {
      .hero-wrap { grid-template-columns: 1fr; gap: 36px; padding-top: 24px; }
      .market-grid { grid-template-columns: 1fr; }
    }
  </style>
</head>
<body>

  <header class="nav-bar">
    <a href="{{ url('/') }}" class="brand">
      <span class="brand-dot">CC</span>
      <span>career<em>compass</em></span>
    </a>

    <div style="display:flex; align-items:center; gap:10px;">
      @auth
        @php
          $workspaceRoute = strtolower(Auth::user()->user_role ?? 'student') === 'admin'
              ? route('admin.dashboard')
              : route('dashboard');
        @endphp
        <a href="{{ $workspaceRoute }}" class="btn btn-primary">Go to Workspace →</a>
      @else
        <a href="{{ route('login') }}" class="btn btn-outline">Log in</a>
        <a href="{{ route('register') }}" class="btn btn-primary">Get Started</a>
      @endauth
    </div>
  </header>

  <main>
    <div class="hero-wrap">
      <!-- Left Column: Bold Editorial Headline & Single Primary Action -->
      <div>
        <div class="kicker">For Computing & IT Students</div>
        <h1 class="hero-headline">
          Find the IT career path that <span style="color:var(--accent);">actually fits you.</span>
        </h1>
        <p class="hero-sub">
          Combine your work interests, hands-on technical skills, and optional GitHub repository activity to see where you stand across {{ $totalRoles }} real-world IT roles.
        </p>

        <div style="display:flex; align-items:center; gap:16px; flex-wrap:wrap;">
          @auth
            <a href="{{ $workspaceRoute }}" class="btn btn-primary" style="padding:14px 28px;">Open Your Dashboard →</a>
          @else
            <a href="{{ route('register') }}" class="btn btn-primary" style="padding:14px 28px;">Create Free Account →</a>
            <span style="font-size:13px; color:var(--muted);">Takes ~5 minutes · Save & resume anytime</span>
          @endauth
        </div>
      </div>

      <!-- Right Column: Dynamically loaded from career_roles table -->
      <div class="domain-sheet">
        <div style="font-size:11px; font-weight:800; text-transform:uppercase; letter-spacing:0.1em; color:var(--muted); margin-bottom:6px;">
          {{ $careerAreas->count() }} Core IT Areas Covered
        </div>
        <h2 style="font-size:20px; margin-bottom:14px;">{{ $totalRoles }} Roles Evaluated</h2>

        @php
          $pillColors = [
              ['bg' => '#e3f1ec', 'fg' => '#1c5b4f'],
              ['bg' => '#fdf0dc', 'fg' => '#9a5b13'],
              ['bg' => '#fbe7e2', 'fg' => '#a4442d'],
              ['bg' => '#e6eef8', 'fg' => '#274f7d'],
              ['bg' => '#f2e8f5', 'fg' => '#693675'],
          ];
        @endphp

        @foreach ($careerAreas as $index => $area)
          @php $color = $pillColors[$index % count($pillColors)]; @endphp
          <div class="domain-row">
            <strong style="font-size:15px;">{{ $area->it_branch }}</strong>
            <span class="domain-pill" style="background:{{ $color['bg'] }}; color:{{ $color['fg'] }};">
              {{ $area->role_count }} {{ \Illuminate\Support\Str::plural('Role', $area->role_count) }}
            </span>
          </div>
        @endforeach
      </div>
    </div>

    <!-- Malaysian IT Job Market Section -->
    <section class="market-band">
      <div class="market-inner">
        <div class="market-eyebrow">Malaysian IT Job Market</div>
        <h2 class="market-title">See what local employers are asking for.</h2>
        <p class="market-sub">
          CareerCompass tracks Malaysian IT job postings so you can explore hiring trends and commonly requested skills as separate market context.
        </p>

        <div class="market-grid">
          <div class="market-card">
            <div class="market-step">01 / Local Listings</div>
            <h3>Malaysian IT job postings</h3>
            <p>Browse IT job vacancies collected from across Malaysia, organised around the career roles in CareerCompass.</p>
          </div>

          <div class="market-card">
            <div class="market-step">02 / Common Skills</div>
            <h3>Skills mentioned in job ads</h3>
            <p>See which programming languages, tools and technical skills employers mention most frequently for each role.</p>
          </div>

          <div class="market-card">
            <div class="market-step">03 / Role Context</div>
            <h3>Explore before you apply</h3>
            <p>Check posting activity and in-demand skills side by side with your matches to plan what to learn next.</p>
          </div>
        </div>
      </div>
    </section>
  </main>

  <footer class="footer-strip">
    <span>Built for IT & Computing undergraduates and job seekers exploring career directions.</span>
    <span>©CareerCompass 2026</span>
  </footer>

</body>
</html>