<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>CareerCompass — IT Career Guidance</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@700;800&display=swap" rel="stylesheet">
  <style>
    :root {
      --bg: #f6f4ee;
      --surface: #ffffff;
      --sand: #ece6d8;
      --ink: #1d322e;
      --muted: #64756e;
      --accent: #225c51;
      --coral: #c96e56;
      --border: #e3dfd4;
    }
    * { box-sizing: border-box; }
    body { margin: 0; background: var(--bg); color: var(--ink); font-family: "DM Sans", sans-serif; -webkit-font-smoothing: antialiased; }
    h1, h2, h3 { font-family: "Manrope", sans-serif; letter-spacing: -0.03em; margin: 0; }
    a { text-decoration: none; color: inherit; }

    .nav { max-width: 1080px; margin: 0 auto; height: 74px; padding: 0 24px; display: flex; justify-content: space-between; align-items: center; }
    .brand { font: 800 20px "Manrope", sans-serif; display: flex; align-items: center; gap: 10px; }
    .brand-dot { width: 30px; height: 30px; border-radius: 9px; background: var(--ink); color: #fff; display: grid; place-items: center; font-size: 13px; }
    .brand em { font-style: normal; color: var(--coral); }
    .nav-links { display: flex; gap: 10px; align-items: center; }

    .btn { display: inline-flex; align-items: center; gap: 8px; padding: 11px 20px; border-radius: 999px; font-weight: 700; font-size: 14px; }
    .btn-primary { background: var(--accent); color: #fff; }
    .btn-primary:hover { background: #1a473e; }
    .btn-outline { background: var(--surface); border: 1px solid var(--border); color: var(--ink); }

    .hero { max-width: 1080px; margin: 20px auto 48px; padding: 0 24px; display: grid; grid-template-columns: 1.15fr 0.85fr; gap: 36px; align-items: center; }
    .kicker { font-size: 11px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.12em; color: var(--coral); margin-bottom: 10px; }
    .hero h1 { font-size: clamp(36px, 4.6vw, 54px); line-height: 1.06; margin-bottom: 16px; }
    .hero p { font-size: 16px; color: var(--muted); line-height: 1.65; max-width: 490px; margin: 0 0 26px; }
    .hero-actions { display: flex; gap: 12px; flex-wrap: wrap; }

    .hero-visual { background: var(--sand); border-radius: 14px 48px 14px 32px; padding: 18px; }
    .hero-visual img { width: 100%; height: 320px; object-fit: cover; border-radius: 10px 38px 10px 24px; display: block; background: #dcd6c8; }

    .steps { max-width: 1080px; margin: 0 auto 72px; padding: 0 24px; display: grid; grid-template-columns: repeat(3, 1fr); gap: 18px; }
    .step-card { background: var(--surface); border: 1px solid var(--border); border-radius: 18px; padding: 24px; }
    .step-num { font: 800 12px "Manrope", sans-serif; color: var(--coral); margin-bottom: 10px; }
    .step-card h3 { font-size: 18px; margin-bottom: 6px; }
    .step-card p { font-size: 14px; color: var(--muted); line-height: 1.55; margin: 0; }

    @media (max-width: 860px) {
      .hero, .steps { grid-template-columns: 1fr; }
    }
  </style>
</head>
<body>
  <header class="nav">
    <a class="brand" href="{{ url('/') }}"><span class="brand-dot">C</span><span>career<em>compass</em></span></a>
    <div class="nav-links">
      @auth
        <a href="{{ route('dashboard') }}" class="btn btn-primary">Go to Dashboard →</a>
      @else
        <a href="{{ route('login') }}" class="btn btn-outline">Log in</a>
        <a href="{{ route('register') }}" class="btn btn-primary">Get Started</a>
      @endauth
    </div>
  </header>

  <section class="hero">
    <div>
      <div class="kicker">For Computing & IT Students</div>
      <h1>Find the IT career path that actually fits you.</h1>
      <p>Combine your career interests, self-assessed technical skills, and optional GitHub repository activity to compare 10 IT roles backed by real job-posting data.</p>
      <div class="hero-actions">
        @auth
          <a href="{{ route('assessments.create') }}" class="btn btn-primary">Start Assessment →</a>
          <a href="{{ route('dashboard') }}" class="btn btn-outline">View Dashboard</a>
        @else
          <a href="{{ route('register') }}" class="btn btn-primary">Create Free Account →</a>
          <a href="{{ route('login') }}" class="btn btn-outline">Log in</a>
        @endauth
      </div>
    </div>

    <div class="hero-visual">
      <img src="{{ asset('images/hero-students.jpg') }}" alt="IT students working on laptops" onerror="this.style.display='none'">
    </div>
  </section>

  <section class="steps">
    <div class="step-card">
      <div class="step-num">01 · INTERESTS & SKILLS</div>
      <h3>4-Step Guided Assessment</h3>
      <p>Rate 10 core IT work activities and 18 technical skills on a clear 0–5 proficiency scale.</p>
    </div>
    <div class="step-card">
      <div class="step-num">02 · GITHUB EVIDENCE</div>
      <h3>Verify with Real Code</h3>
      <p>Connect your GitHub username to inspect changed files across public repos before submitting.</p>
    </div>
    <div class="step-card">
      <div class="step-num">03 · WSM RANKING</div>
      <h3>Ranked Role Matches</h3>
      <p>Get your top primary career match, two alternatives, and current job-posting skill trends.</p>
    </div>
  </section>
</body>
</html>