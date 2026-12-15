@extends('layouts.template')

@section('title', 'Edit Profile — CareerCompass')

@section('content')
  <style>
    .profile-card {
      background: var(--surface);
      border: 1px solid var(--border);
      border-radius: 18px;
      padding: 28px 30px;
      margin-bottom: 22px;
    }
    .profile-card h2 {
      font-size: 19px;
      color: var(--ink);
      margin-bottom: 4px;
    }
    .profile-card p {
      font-size: 13px;
      color: var(--muted);
      margin-bottom: 18px;
    }
    .profile-two-col {
      display: grid;
      grid-template-columns: repeat(2, minmax(0, 1fr));
      gap: 28px;
    }
    .profile-section-title {
      font-size: 16px;
      font-weight: 800;
      color: var(--ink);
      margin-bottom: 4px;
    }
    .profile-section-sub {
      font-size: 13px;
      color: var(--muted);
      margin-bottom: 18px;
    }
    .field-label {
      display: block;
      font-size: 13px;
      font-weight: 700;
      color: var(--ink);
      margin-bottom: 6px;
    }
    .field-input {
      width: 100%;
      padding: 11px 14px;
      border: 1px solid #cfc9bc;
      border-radius: 10px;
      background: var(--bg);
      color: var(--ink);
      font-size: 14px;
      margin-bottom: 14px;
      outline: none;
    }
    .field-input:focus {
      border-color: var(--accent);
      background: #fff;
    }
    .field-error {
      color: #b2422d;
      font-size: 12px;
      margin-top: -8px;
      margin-bottom: 12px;
    }
    .btn-save {
      background: var(--accent);
      color: #fff;
      border: none;
      padding: 12px 26px;
      border-radius: 10px;
      font-weight: 700;
      font-size: 14px;
      cursor: pointer;
    }
    .btn-save:hover { background: #1a473e; }

    .profile-danger {
      border-color: #e7bfb3;
    }
    .btn-danger {
      background: var(--coral);
      color: #fff;
      border: none;
      padding: 11px 22px;
      border-radius: 10px;
      font-weight: 700;
      font-size: 13.5px;
      cursor: pointer;
    }
    .btn-danger:hover { background: #b55c44; }
    .btn-cancel {
      background: var(--subtle);
      color: var(--ink);
      border: 1px solid var(--border);
      padding: 11px 20px;
      border-radius: 10px;
      font-weight: 700;
      font-size: 13.5px;
      cursor: pointer;
    }
    .confirm-delete-box {
      display: none;
      margin-top: 18px;
      padding: 20px;
      border-radius: 14px;
      background: #fdf6f4;
      border: 1px solid #e7bfb3;
    }
    .confirm-delete-box.open { display: block; }

    @media (max-width: 960px) {
      .profile-two-col { grid-template-columns: 1fr; }
    }
  </style>

  <div style="margin-bottom:26px;">
    <div style="font-size:12px; font-weight:800; text-transform:uppercase; letter-spacing:0.12em; color:var(--coral); margin-bottom:6px;">
      Account Settings
    </div>
    <h1 style="font-size:clamp(26px, 3vw, 34px);">Student Profile</h1>
    <p style="font-size:15px; color:var(--muted); margin-top:4px;">
      Manage your CareerCompass name, email address, and account password.
    </p>
  </div>

  {{-- Single Unified Form with ONE Save Button --}}
  <form method="POST" action="{{ route('profile.update') }}" class="profile-card">
    @csrf
    @method('PATCH')

    <div class="profile-two-col">
      {{-- Left Column: Profile Information --}}
      <div>
        <div class="profile-section-title">Profile Information</div>
        <div class="profile-section-sub">Update your account's display name and email address.</div>

        <label class="field-label" for="name">Name</label>
        <input id="name" name="name" type="text" class="field-input" value="{{ old('name', $user->name) }}" required autocomplete="name">
        @error('name')
          <div class="field-error">{{ $message }}</div>
        @enderror

        <label class="field-label" for="email">Email</label>
        <input id="email" name="email" type="email" class="field-input" value="{{ old('email', $user->email) }}" required autocomplete="username">
        @error('email')
          <div class="field-error">{{ $message }}</div>
        @enderror
      </div>

      {{-- Right Column: Optional Password Change --}}
      <div>
        <div class="profile-section-title">Change Password <span style="font-weight:500; color:var(--muted); font-size:13px;">(Optional)</span></div>
        <div class="profile-section-sub">Leave blank if you do not want to change your current password.</div>

        <label class="field-label" for="current_password">Current Password</label>
        <input id="current_password" name="current_password" type="password" class="field-input" autocomplete="current-password">
        @error('current_password')
          <div class="field-error">{{ $message }}</div>
        @enderror

        <label class="field-label" for="password">New Password</label>
        <input id="password" name="password" type="password" class="field-input" autocomplete="new-password">
        @error('password')
          <div class="field-error">{{ $message }}</div>
        @enderror

        <label class="field-label" for="password_confirmation">Confirm New Password</label>
        <input id="password_confirmation" name="password_confirmation" type="password" class="field-input" autocomplete="new-password">
      </div>
    </div>

    <div style="display:flex; align-items:center; gap:14px; margin-top:10px; padding-top:18px; border-top:1px solid var(--border);">
      <button type="submit" class="btn-save">Save Changes</button>

      @if (session('status') === 'profile-updated')
        <span style="color:var(--accent); font-size:13.5px; font-weight:700;">✓ Profile updated successfully.</span>
      @endif
    </div>
  </form>

  {{-- Working Delete Account Card --}}
  <div class="profile-card profile-danger">
    <h2>Delete Account</h2>
    <p style="max-width:65ch;">
      Once your account is deleted, all of your assessments, saved career matches, and profile data will be permanently deleted.
    </p>

    <button type="button" class="btn-danger" id="openDeleteBtn" onclick="document.getElementById('confirmDeleteBox').classList.add('open'); this.style.display='none';">
      Delete Account
    </button>

    <div id="confirmDeleteBox" class="confirm-delete-box {{ $errors->userDeletion->isNotEmpty() ? 'open' : '' }}">
      <form method="POST" action="{{ route('profile.destroy') }}">
        @csrf
        @method('DELETE')

        <div style="font-size:15px; font-weight:800; color:var(--ink); margin-bottom:4px;">
          Are you sure you want to delete your account?
        </div>
        <p style="font-size:13px; color:var(--muted); margin-bottom:14px;">
          Please enter your password to permanently confirm account deletion.
        </p>

        <div style="max-width:380px;">
          <input
            type="password"
            name="password"
            class="field-input"
            placeholder="Enter your password"
            required
          >
          @if ($errors->userDeletion->has('password'))
            <div class="field-error">{{ $errors->userDeletion->first('password') }}</div>
          @endif
        </div>

        <div style="display:flex; gap:10px; align-items:center;">
          <button type="submit" class="btn-danger">Confirm Permanent Delete</button>
          <button type="button" class="btn-cancel" onclick="document.getElementById('confirmDeleteBox').classList.remove('open'); document.getElementById('openDeleteBtn').style.display='inline-block';">
            Cancel
          </button>
        </div>
      </form>
    </div>
  </div>
@endsection