@extends('layouts.template')

@section('title', 'Career Recommendations — CareerCompass')

@push('styles')
  <link rel="stylesheet" href="{{ asset('css/results.css') }}">
@endpush

@section('content')
  @if (session('success'))
    <div class="flash-success">{{ session('success') }}</div>
  @endif

  <div class="hero-header">
    <div>
      <div class="kicker">Assessment Complete · Your Direction</div>
      <h1>Your Recommended IT Paths</h1>
      <div class="meta-line">
        Completed {{ \Carbon\Carbon::parse($assessment->completed_at ?? now())->format('d M Y, h:i A') }}
        · Ranked from your skill experience & career interests
      </div>
    </div>
  </div>

  {{-- 4 Activity-Diagram Tabs --}}
  <nav class="tab-bar" aria-label="Result sections">
    <button type="button" class="tab-btn active" onclick="openTab('matches', this)"><b>01</b> Your Matches</button>
    <button type="button" class="tab-btn" onclick="openTab('skills', this)"><b>02</b> Skills in Job Postings</button>
    <button type="button" class="tab-btn" onclick="openTab('explore', this)"><b>03</b> Explore All {{ $allRolesPayload->count() }} Roles</button>
    <button type="button" class="tab-btn" onclick="openTab('method', this)"><b>04</b> How We Matched You</button>
  </nav>

  {{-- Separate Partial Files for Each Tab --}}
  @include('assessments.partials.result-matches')
  @include('assessments.partials.result-skills')
  @include('assessments.partials.result-explore')
  @include('assessments.partials.result-method')

  <div class="bottom-actions">
    <a href="{{ route('dashboard') }}" class="btn btn-outline btn-pill">← Back to User Dashboard</a>
    <a href="{{ route('assessments.create') }}" class="btn btn-primary btn-pill">Retake Assessment ↻</a>
  </div>

  <script>
    const topThree = @json($topThreePayload);
    const allRoles = @json($allRolesPayload);
    let selectedPostingId = topThree.length ? topThree[0].id : null;
    let selectedExploreId = allRoles.length ? allRoles[0].id : null;

    function openTab(key, btn) {
      document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
      if (btn) btn.classList.add('active');
      ['matches', 'skills', 'explore', 'method'].forEach(t => {
        document.getElementById('tab-' + t).classList.toggle('hidden', t !== key);
      });
      if (key === 'skills') renderPostings();
      if (key === 'explore') renderExplore();
    }

    function jumpToSkills(roleId) {
      selectedPostingId = roleId;
      openTab('skills', document.querySelectorAll('.tab-btn')[1]);
      window.scrollTo({ top: 0, behavior: 'smooth' });
    }
  </script>
@endsection