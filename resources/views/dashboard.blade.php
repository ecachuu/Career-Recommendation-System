@extends('layouts.template')

@section('title', 'Dashboard — CareerCompass')

@section('content')
  @php
    $user = Auth::user();
    $totalAssessments = \Illuminate\Support\Facades\DB::table('assessments')
        ->where('user_id', $user->id)
        ->count();

    $latestAssessment = \Illuminate\Support\Facades\DB::table('assessments')
        ->where('user_id', $user->id)
        ->orderByDesc('completed_at')
        ->first();

    $latestPrimary = null;
    if ($latestAssessment) {
        $latestPrimary = \Illuminate\Support\Facades\DB::table('recommendations')
            ->join('career_roles', 'recommendations.role_id', '=', 'career_roles.role_id')
            ->where('recommendations.assessment_id', $latestAssessment->assessment_id)
            ->orderByDesc('recommendations.final_score')
            ->select('career_roles.role_name', 'career_roles.IT_branch', 'recommendations.final_score')
            ->first();
    }

    $githubProfile = \Illuminate\Support\Facades\DB::table('github_profiles')
        ->where('user_id', $user->id)
        ->first();
  @endphp

  <div class="page-head">
    <div>
      <div style="font-size:11px; font-weight:800; text-transform:uppercase; letter-spacing:0.12em; color:var(--coral); margin-bottom:4px;">Student Workspace</div>
      <h1>Welcome back, {{ $user->name }}</h1>
      <p style="font-size:14px; color:var(--muted); margin-top:4px;">Track your assessments, GitHub connection, and recommended IT paths.</p>
    </div>
    <div style="display:flex; gap:10px; flex-wrap:wrap;">
      <a href="{{ route('profile.edit') }}" class="btn btn-outline">Edit Profile</a>
      <form method="POST" action="{{ route('logout') }}" style="margin:0;">
        @csrf
        <button type="submit" class="btn btn-danger">Log out</button>
      </form>
    </div>
  </div>

  {{-- Latest Recommendation Banner --}}
  <div style="background:var(--ink); color:#fff; border-radius:12px 36px 12px 24px; padding:28px 32px; margin-bottom:22px; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:18px;">
    @if ($latestPrimary)
      <div>
        <div style="font-size:11px; font-weight:700; text-transform:uppercase; letter-spacing:0.1em; color:#f4c7b8; margin-bottom:6px;">Latest Top Match · {{ number_format($latestPrimary->final_score, 1) }}% Fit</div>
        <h2 style="font-size:28px; color:#fff; margin-bottom:4px;">{{ $latestPrimary->role_name }}</h2>
        <p style="font-size:13px; color:#bdd1ca;">{{ $latestPrimary->IT_branch }} · Report #{{ $latestAssessment->assessment_id }}</p>
      </div>
      <div style="display:flex; gap:10px; flex-wrap:wrap;">
        <a href="{{ route('results.show', $latestAssessment->assessment_id) }}" class="btn" style="background:#f4d3c6; color:var(--ink); border-radius:999px;">View Full Report →</a>
        <a href="{{ route('assessments.create') }}" class="btn" style="background:rgba(255,255,255,0.12); color:#fff; border-radius:999px;">Retake Assessment</a>
      </div>
    @else
      <div>
        <div style="font-size:11px; font-weight:700; text-transform:uppercase; letter-spacing:0.1em; color:#f4c7b8; margin-bottom:6px;">Ready When You Are</div>
        <h2 style="font-size:26px; color:#fff; margin-bottom:4px;">No career assessment taken yet</h2>
        <p style="font-size:13px; color:#bdd1ca;">Takes ~5 minutes to evaluate your interests, skills, and GitHub activity.</p>
      </div>
      <a href="{{ route('assessments.create') }}" class="btn" style="background:#f4d3c6; color:var(--ink); border-radius:999px;">Start First Assessment →</a>
    @endif
  </div>

  {{-- 3 Summary Cards --}}
  <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(240px, 1fr)); gap:16px;">
    <div class="history-card" style="flex-direction:column; align-items:flex-start;">
      <span style="font-size:12px; color:var(--muted); font-weight:700;">COMPLETED ASSESSMENTS</span>
      <div style="font:800 32px 'Manrope', sans-serif; margin:6px 0;">{{ $totalAssessments }}</div>
      <a href="{{ route('assessments.index') }}" style="font-size:13px; font-weight:700; color:var(--accent);">View Assessment History →</a>
    </div>

    <div class="history-card" style="flex-direction:column; align-items:flex-start;">
      <span style="font-size:12px; color:var(--muted); font-weight:700;">GITHUB PROFILE</span>
      <div style="font:800 20px 'Manrope', sans-serif; margin:10px 0 8px;">
        {{ $githubProfile ? '@' . $githubProfile->github_username : 'Not connected yet' }}
      </div>
      <a href="{{ route('assessments.create') }}" style="font-size:13px; font-weight:700; color:var(--accent);">
        {{ $githubProfile ? 'Update in next assessment →' : 'Connect during assessment →' }}
      </a>
    </div>

    <div class="history-card" style="flex-direction:column; align-items:flex-start;">
      <span style="font-size:12px; color:var(--muted); font-weight:700;">EXPLORE CAREERS</span>
      <div style="font:800 20px 'Manrope', sans-serif; margin:10px 0 8px;">10 IT Career Roles</div>
      <a href="{{ $latestAssessment ? route('results.show', $latestAssessment->assessment_id) : route('assessments.create') }}" style="font-size:13px; font-weight:700; color:var(--accent);">
        Compare roles & job trends →
      </a>
    </div>
  </div>
@endsection