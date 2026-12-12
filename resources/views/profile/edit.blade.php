@extends('layouts.template')

@section('title', 'Edit Profile — CareerCompass')

@section('content')
  <style>
    .profile-grid {
      display: grid;
      grid-template-columns: repeat(2, minmax(0, 1fr));
      gap: 22px;
      align-items: start;
    }
    .profile-card {
      background: var(--surface);
      border: 1px solid var(--border);
      border-radius: 18px;
      padding: 28px 30px;
    }
    .profile-card h2 {
      font-size: 20px;
      color: var(--ink);
      margin-bottom: 4px;
    }
    .profile-card p {
      font-size: 13px;
      color: var(--muted);
      margin-bottom: 18px;
    }
    .profile-card label {
      display: block;
      font-size: 13px;
      font-weight: 700;
      color: var(--ink);
      margin-bottom: 6px;
    }
    .profile-card input[type="text"],
    .profile-card input[type="email"],
    .profile-card input[type="password"] {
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
    .profile-card input:focus {
      border-color: var(--accent);
      background: #fff;
    }
    .profile-card button[type="submit"] {
      background: var(--accent);
      color: #fff;
      padding: 11px 22px;
      border-radius: 10px;
      font-weight: 700;
      font-size: 13px;
      text-transform: none;
      letter-spacing: 0;
    }
    .profile-card button[type="submit"]:hover {
      background: #1a473e;
    }
    .profile-card .text-red-600 {
      color: #b2422d;
      font-size: 12px;
      margin-top: -8px;
      margin-bottom: 12px;
    }
    .profile-card .text-green-600,
    .profile-card .text-gray-600 {
      color: var(--accent);
      font-size: 13px;
      font-weight: 600;
    }
    .profile-danger {
      grid-column: 1 / -1;
      border-color: #e7bfb3;
    }
    .profile-danger button {
      background: var(--coral) !important;
      color: #fff !important;
    }
    @media (max-width: 960px) {
      .profile-grid { grid-template-columns: 1fr; }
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

  <div class="profile-grid">
    <div class="profile-card">
      @include('profile.partials.update-profile-information-form')
    </div>

    <div class="profile-card">
      @include('profile.partials.update-password-form')
    </div>

    <div class="profile-card profile-danger">
      @include('profile.partials.delete-user-form')
    </div>
  </div>
@endsection