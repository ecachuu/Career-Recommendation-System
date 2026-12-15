<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Log in — CareerCompass</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="{{ asset('css/auth.css') }}">
</head>
<body>
  <div class="auth-split">
    <aside class="auth-left">
      <a class="brand" href="{{ url('/') }}"><span class="brand-dot">C</span><span>career<em>compass</em></span></a>
      <div>
        <div class="left-copy">
          <h1>Good to have you back.</h1>
          <p>Your next step is still yours to shape. Pick up where you left off and keep exploring.</p>
        </div>
        <div class="photo-frame">
          <img src="{{ asset('images/auth-login.jpg') }}" alt="Students collaborating" onerror="this.style.display='none'">
        </div>
        <div class="left-foot">A little progress is still progress.</div>
      </div>
    </aside>

    <main class="auth-right">
      <div class="form-box">
        <a href="{{ url('/') }}" class="back-link">← Back to home</a>
        <div class="kicker">Welcome Back</div>
        <h2>Log in to CareerCompass</h2>
        <p class="sub">Ready to pick up your career exploration?</p>

        @if (session('status'))
          <p class="err" style="color:var(--accent); margin-bottom:14px;">{{ session('status') }}</p>
        @endif

        <form method="POST" action="{{ route('login') }}">
          @csrf
          <div class="field">
            <label for="email">Email address</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" placeholder="you@example.com" required autofocus>
            @error('email') <div class="err">{{ $message }}</div> @enderror
          </div>

          <div class="field">
            <label for="password">Password</label>
            <input id="password" type="password" name="password" placeholder="Enter your password" required>
            @error('password') <div class="err">{{ $message }}</div> @enderror
          </div>

          <div class="row-between">
            <label><input type="checkbox" name="remember"> Remember me</label>
            <!-- @if (Route::has('password.request'))
              //<a href="{{ route('password.request') }}">Forgot password?</a>
            @endif -->
          </div>

          <button type="submit" class="btn-submit">Log in →</button>
        </form>

        <div class="switch-link">
          New to CareerCompass? <a href="{{ route('register') }}">Create an account</a>
        </div>
      </div>
    </main>
  </div>
</body>
</html>