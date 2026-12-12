<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>CareerCompass — IT Career Guidance for Computing Students</title>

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

    /* Right Side: Clean Domain Index Sheet (Replaces the empty pill & 3 AI boxes) */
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
    }

    /* Bottom Quiet Strip */
    .footer-strip {
      max-width: 1240px;
      margin: 0 auto;
      padding: 24px 36px 40px;
      border-top: 1px solid var(--border);
      display: flex;
      justify-content: space-between;
      flex-wrap: wrap;
      gap: 14px;
      font-size: 13px;
      color: var(--muted);
    }

    @media (max-width: 920px) {
      .hero-wrap { grid-template-columns: 1fr; gap: 36px; padding-top: 24px; }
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
        <a href="{{ route('dashboard') }}" class="btn btn-primary">Go to Workspace →</a>
      @else
        <a href="{{ route('login') }}" class="btn btn-outline">Log in</a>
        <a href="{{ route('register') }}" class="btn btn-primary">Get Started</a>
      @endauth
    </div>
  </header>

  <main class="hero-wrap">
    <!-- Left Column: Bold Editorial Headline & Single Primary Action -->
    <div>
      <div class="kicker">For Computing & IT Students</div>
      <h1 class="hero-headline">
        Find the IT career path that <span style="color:var(--accent);">actually fits you.</span>
      </h1>
      <p class="hero-sub">
        Combine your work interests, hands-on technical skills, and optional GitHub repository activity to see where you stand across 10 real-world IT roles.
      </p>

      <div style="display:flex; align-items:center; gap:16px; flex-wrap:wrap;">
        @auth
          <a href="{{ route('dashboard') }}" class="btn btn-primary" style="padding:14px 28px;">Open Your Dashboard →</a>
        @else
          <a href="{{ route('register') }}" class="btn btn-primary" style="padding:14px 28px;">Create Free Account →</a>
          <span style="font-size:13px; color:var(--muted);">Takes ~5 minutes · Save & resume anytime</span>
        @endauth
      </div>
    </div>

    <!-- Right Column: The 5 IT Domains Covered -->
    <div class="domain-sheet">
      <div style="font-size:11px; font-weight:800; text-transform:uppercase; letter-spacing:0.1em; color:var(--muted); margin-bottom:6px;">
        5 Core IT Areas Covered
      </div>
      <h2 style="font-size:20px; margin-bottom:14px;">10 Roles Evaluated</h2>

      <div class="domain-row">
        <strong style="font-size:15px;">Software Development & Testing</strong>
        <span class="domain-pill" style="background:#e3f1ec; color:#1c5b4f;">2 Roles</span>
      </div>

      <div class="domain-row">
        <strong style="font-size:15px;">Data & Artificial Intelligence</strong>
        <span class="domain-pill" style="background:#fdf0dc; color:#9a5b13;">2 Roles</span>
      </div>

      <div class="domain-row">
        <strong style="font-size:15px;">Cybersecurity</strong>
        <span class="domain-pill" style="background:#fbe7e2; color:#a4442d;">2 Roles</span>
      </div>

      <div class="domain-row">
        <strong style="font-size:15px;">Cloud & Infrastructure</strong>
        <span class="domain-pill" style="background:#e6eef8; color:#274f7d;">2 Roles</span>
      </div>

      <div class="domain-row">
        <strong style="font-size:15px;">UI/UX & Product</strong>
        <span class="domain-pill" style="background:#f2e8f5; color:#693675;">2 Roles</span>
      </div>
    </div>
  </main>

  <footer class="footer-strip">
    <span>Built for IT & Computing undergraduates exploring career directions.</span>
    <span>10 Interest Questions · Optional GitHub Sync · 18 Technical Skills</span>
  </footer>

</body>
</html>