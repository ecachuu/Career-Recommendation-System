<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Create Account — CareerCompass</title>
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
          <h1>Make room for a new possibility.</h1>
          <p>You don't need to have your whole career figured out. Start with what you know about yourself today.</p>
        </div>
        <div class="photo-frame">
          <img src="{{ asset('images/auth-register.jpg') }}" alt="Students working together" onerror="this.style.display='none'">
        </div>
        <div class="left-foot">Your journey, at your own pace.</div>
      </div>
    </aside>

    <main class="auth-right">
      <div class="form-box">
        <a href="{{ url('/') }}" class="back-link">← Back to home</a>
        <div class="kicker">Start Exploring</div>
        <h2>Create your account</h2>
        <p class="sub">A few details to get your CareerCompass profile started.</p>

        <form method="POST" action="{{ route('register') }}">
          @csrf
          <div class="field">
            <label for="name">Full name</label>
            <input id="name" type="text" name="name" value="{{ old('name') }}" placeholder="e.g. Aina Rahman" required autofocus>
            @error('name') <div class="err">{{ $message }}</div> @enderror
          </div>

          <div class="field">
            <label for="email">Email address</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" placeholder="you@example.com" required>
            @error('email') <div class="err">{{ $message }}</div> @enderror
          </div>

          <div class="field">
            <label for="password">Password</label>
            <input id="password" type="password" name="password" placeholder="At least 8 characters" required>
            @error('password') <div class="err">{{ $message }}</div> @enderror
          </div>

          <div class="field">
            <label for="password_confirmation">Confirm password</label>
            <input id="password_confirmation" type="password" name="password_confirmation" placeholder="Re-enter your password" required>
          </div>

          <button type="submit" class="btn-submit">Create account →</button>
        </form>

        <div class="switch-link">
          Already have an account? <a href="{{ route('login') }}">Log in</a>
        </div>
      </div>
    </main>
  </div>
</body>
</html>