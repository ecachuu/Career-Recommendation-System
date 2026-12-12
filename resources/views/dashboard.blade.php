@extends('layouts.template')

@section('title', 'Dashboard — CareerCompass')

@section('content')
  @php
    $user = Auth::user();
    $userId = $user->user_id ?? $user->id;

    // 1. Check if the student has an unfinished 'in_progress' draft
    $draftAssessment = \Illuminate\Support\Facades\DB::table('assessments')
        ->where('user_id', $userId)
        ->where('status', 'in_progress')
        ->orderByDesc('assessment_id')
        ->first();

    $draftAnsweredCount = $draftAssessment
        ? \Illuminate\Support\Facades\DB::table('assessment_answers')
            ->where('assessment_id', $draftAssessment->assessment_id)
            ->count()
        : 0;

    // 2. Fetch ONLY the latest completed assessment
    $latestAssessment = \Illuminate\Support\Facades\DB::table('assessments')
        ->where('user_id', $userId)
        ->where('status', 'completed')
        ->orderByDesc('completed_at')
        ->orderByDesc('assessment_id')
        ->first();

    $topRecommendations = $latestAssessment
        ? \Illuminate\Support\Facades\DB::table('recommendations')
            ->join('career_roles', 'recommendations.role_id', '=', 'career_roles.role_id')
            ->where('recommendations.assessment_id', $latestAssessment->assessment_id)
            ->orderByDesc('recommendations.final_score')
            ->select(
                'career_roles.role_id',
                'career_roles.role_name',
                'career_roles.it_branch',
                'career_roles.description',
                'recommendations.skill_match_score',
                'recommendations.interest_score',
                'recommendations.final_score'
            )
            ->take(3)
            ->get()
        : collect();

    $primaryMatch       = $topRecommendations->first();
    $alternativeMatches = $topRecommendations->slice(1, 2)->values();

    // 3. Linked GitHub account
    $githubProfile = \Illuminate\Support\Facades\DB::table('github_profiles')
        ->where('user_id', $userId)
        ->first();

    // 4. All 10 IT Career Paths across the 5 IT branches (no descriptions)
    $careerTracks = \Illuminate\Support\Facades\DB::table('career_roles')
        ->select('role_id', 'role_name', 'it_branch')
        ->orderBy('role_id')
        ->get();

    $itBranches = $careerTracks->pluck('it_branch')->unique()->values();
  @endphp

  <style>
    /* Editorial Typography & Open Canvas */
    .editorial-header {
      padding-bottom: 28px;
      border-bottom: 1px solid var(--border);
      display: flex;
      justify-content: space-between;
      align-items: flex-end;
      flex-wrap: wrap;
      gap: 20px;
    }
    .eyebrow {
      font-size: 12px;
      font-weight: 700;
      letter-spacing: 0.08em;
      text-transform: uppercase;
      color: var(--coral);
      margin-bottom: 8px;
    }
    .editorial-title {
      font-size: clamp(30px, 3.6vw, 42px);
      line-height: 1.12;
      color: var(--ink);
    }

    /* Split Editorial Layout: Left Focus Column + Right Context Rail */
    .split-workspace {
      display: grid;
      grid-template-columns: minmax(0, 1.55fr) minmax(280px, 0.85fr);
      gap: 44px;
      padding-top: 32px;
      align-items: start;
    }

    /* Result Spotlight (Clean White Sheet with Subtle Left Accent Border) */
    .result-sheet {
      background: var(--surface);
      border: 1px solid var(--border);
      border-left: 5px solid var(--accent);
      border-radius: 16px;
      padding: 32px 34px;
    }
    .score-pill {
      display: inline-flex;
      align-items: center;
      gap: 6px;
      font-size: 13px;
      font-weight: 700;
      color: var(--accent);
      background: var(--accent-soft);
      padding: 6px 14px;
      border-radius: 999px;
    }

    /* Clean Hairline Rows for Alternative Matches & Career Tracks */
    .clean-list {
      border-top: 1px solid var(--border);
      margin-top: 14px;
    }
    .clean-list-row {
      display: flex;
      justify-content: space-between;
      align-items: center;
      gap: 16px;
      padding: 14px 4px;
      border-bottom: 1px solid var(--border);
      transition: padding-left 0.15s ease;
    }
    .clean-list-row:hover {
      padding-left: 10px;
    }

    /* Right Rail (Warm Subtle Tint, No Heavy Borders) */
    .side-note-panel {
      background: var(--subtle);
      border-radius: 16px;
      padding: 26px;
    }
    .step-line {
      display: flex;
      gap: 14px;
      padding: 14px 0;
      border-bottom: 1px solid var(--border);
    }
    .step-line:last-child { border-bottom: 0; padding-bottom: 0; }
    .step-dot {
      width: 26px;
      height: 26px;
      border-radius: 50%;
      background: var(--ink);
      color: #fff;
      font: 700 12px "Manrope", sans-serif;
      display: grid;
      place-items: center;
      flex-shrink: 0;
      margin-top: 2px;
    }

    @media (max-width: 960px) {
      .split-workspace { grid-template-columns: 1fr; gap: 28px; }
    }
  </style>

  <!-- 1. Open Editorial Header (Single Primary Action, No Duplicate Buttons) -->
  <div class="editorial-header">
    <div>
      <div class="eyebrow">Hello, {{ $user->name }}</div>
      <h1 class="editorial-title">
        @if ($draftAssessment)
          Pick up where you left off.
        @elseif ($primaryMatch)
          Your best-fit IT direction is {{ $primaryMatch->role_name }}.
        @else
          Find the IT career that fits how you think and build.
        @endif
      </h1>
    </div>

    @if ($draftAssessment)
      <a href="{{ route('assessments.create', ['draft' => $draftAssessment->assessment_id]) }}" class="btn btn-coral">
        Continue Assessment ({{ $draftAnsweredCount }}/28) →
      </a>
    @elseif ($primaryMatch)
      <a href="{{ route('results.show', $latestAssessment->assessment_id) }}" class="btn btn-primary">
        View Full Career Report →
      </a>
    @else
      <a href="{{ route('assessments.create') }}" class="btn btn-primary">
        Start Career Assessment →
      </a>
    @endif
  </div>

  <!-- 2. Main Split Workspace -->
  <div class="split-workspace">
    <!-- LEFT COLUMN: Either Latest Match OR All 10 IT Roles List -->
    <div>
      @if ($draftAssessment)
        <div style="background:var(--coral-soft); border-radius:14px; padding:18px 22px; margin-bottom:26px; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px;">
          <div>
            <strong style="font-size:15px; color:#8f3d29;">Assessment in progress ({{ $draftAnsweredCount }} of 28 questions saved)</strong>
            <p style="font-size:13px; color:#6d473d; margin-top:2px;">Your answers are safely stored. Finish the remaining questions whenever you're ready.</p>
          </div>
          <a href="{{ route('assessments.create', ['draft' => $draftAssessment->assessment_id]) }}" style="font-size:13px; font-weight:700; color:#8f3d29;">
            Resume now →
          </a>
        </div>
      @endif

      @if ($primaryMatch)
        <!-- Latest Top Recommendation -->
        <div class="result-sheet">
          <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px; margin-bottom:14px;">
            <span class="score-pill">{{ number_format($primaryMatch->final_score, 1) }}% Overall Match</span>
            <span style="font-size:13px; color:var(--muted);">{{ $primaryMatch->it_branch }}</span>
          </div>

          <h2 style="font-size:28px; margin-bottom:10px;">{{ $primaryMatch->role_name }}</h2>
          <p style="font-size:15px; color:var(--muted); margin-bottom:24px;">
            {{ $primaryMatch->description }}
          </p>

          <!-- Simple, Honest Two-Bar Comparison -->
          <div style="display:grid; grid-template-columns:repeat(2, minmax(0, 1fr)); gap:22px; padding-top:20px; border-top:1px solid var(--border);">
            <div>
              <div style="display:flex; justify-content:space-between; font-size:13px; margin-bottom:6px;">
                <span style="color:var(--muted);">Your Skill Fit</span>
                <strong>{{ number_format($primaryMatch->skill_match_score, 1) }}%</strong>
              </div>
              <div style="height:7px; border-radius:999px; background:var(--subtle); overflow:hidden;">
                <div style="height:100%; width:{{ min(100, $primaryMatch->skill_match_score) }}%; background:var(--accent);"></div>
              </div>
            </div>

            <div>
              <div style="display:flex; justify-content:space-between; font-size:13px; margin-bottom:6px;">
                <span style="color:var(--muted);">Your Interest Fit</span>
                <strong>{{ number_format($primaryMatch->interest_score, 1) }}%</strong>
              </div>
              <div style="height:7px; border-radius:999px; background:var(--subtle); overflow:hidden;">
                <div style="height:100%; width:{{ min(100, $primaryMatch->interest_score) }}%; background:var(--coral);"></div>
              </div>
            </div>
          </div>
        </div>

        <!-- Close Alternatives as Clean Editorial Rows -->
        @if ($alternativeMatches->isNotEmpty())
          <div style="margin-top:32px;">
            <div style="font-size:12px; font-weight:700; text-transform:uppercase; letter-spacing:0.08em; color:var(--muted);">
              Other Strong Fits For You
            </div>
            <div class="clean-list">
              @foreach ($alternativeMatches as $idx => $alt)
                <a href="{{ route('results.show', $latestAssessment->assessment_id) }}" class="clean-list-row">
                  <div>
                    <span style="font-size:12px; font-weight:700; color:var(--accent); margin-right:8px;">#{{ $idx + 2 }}</span>
                    <strong style="font-size:16px;">{{ $alt->role_name }}</strong>
                    <span style="font-size:13px; color:var(--muted); margin-left:8px;">· {{ $alt->it_branch }}</span>
                  </div>
                  <strong style="font:800 16px 'Manrope', sans-serif; color:var(--ink);">{{ number_format($alt->final_score, 1) }}%</strong>
                </a>
              @endforeach
            </div>
          </div>
        @endif
      @else
        <!-- New User: Open Editorial Intro + Clean List of All 10 IT Roles (No Descriptions) -->
        <p style="font-size:16px; color:var(--muted); max-width:60ch; margin-bottom:24px;">
          Not sure what IT career path to pursue? Maybe this can help you know where to start
        </p>

        <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:8px;">
          <span style="font-size:12px; font-weight:700; text-transform:uppercase; letter-spacing:0.08em; color:var(--muted);">
            All {{ $careerTracks->count() }} IT Career Paths Across {{ $itBranches->count() }} Branches Covered
          </span>
        </div>

        <div class="clean-list">
          @foreach ($careerTracks as $role)
            <div class="clean-list-row">
              <div style="font:700 16px 'Manrope', sans-serif; color:var(--ink);">{{ $role->role_name }}</div>
              <span style="font-size:12px; font-weight:600; color:var(--accent); white-space:nowrap;">
                {{ $role->it_branch }}
              </span>
            </div>
          @endforeach
        </div>
      @endif
    </div>

    <!-- RIGHT COLUMN: Quiet, Human-Friendly Guide & GitHub Status -->
    <aside style="display:grid; gap:20px;">
      <div class="side-note-panel">
        <h3 style="font-size:17px; margin-bottom:4px;">How it works</h3>
        <p style="font-size:13px; color:var(--muted); margin-bottom:14px;">Takes about 5 minutes. You can save and exit anytime.</p>

        <div class="step-line">
          <div class="step-dot">1</div>
          <div>
            <strong style="font-size:14px;">Share your interests</strong>
            <p style="font-size:13px; color:var(--muted);">Rate 10 day-to-day IT activities from 1 to 5.</p>
          </div>
        </div>

        <div class="step-line">
          <div class="step-dot">2</div>
          <div>
            <strong style="font-size:14px;">Connect GitHub (optional)</strong>
            <p style="font-size:13px; color:var(--muted);">We check your public repositories to surface languages you’ve coded in.</p>
          </div>
        </div>

        <div class="step-line">
          <div class="step-dot">3</div>
          <div>
            <strong style="font-size:14px;">Rate & confirm your skills</strong>
            <p style="font-size:13px; color:var(--muted);">Rate 18 technical skills and review any GitHub matches before submitting.</p>
          </div>
        </div>
      </div>

      <!-- GitHub Status Footnote -->
      <div style="padding:18px 22px; border:1px solid var(--border); border-radius:14px; background:var(--surface);">
        <div style="font-size:11px; font-weight:700; text-transform:uppercase; letter-spacing:0.08em; color:var(--muted); margin-bottom:4px;">
          GitHub Account
        </div>
        @if ($githubProfile)
          <div style="font:700 15px 'Manrope', sans-serif; color:var(--ink);">Connected as {{ '@' . $githubProfile->github_username }}</div>
          <p style="font-size:12px; color:var(--muted); margin-top:4px;">You can refresh or change this username anytime inside Step 2 of the assessment.</p>
        @else
          <div style="font:700 15px 'Manrope', sans-serif; color:var(--ink);">Not linked yet</div>
          <p style="font-size:12px; color:var(--muted); margin-top:4px;">You can link it during the assessment if you have public repositories.</p>
        @endif
      </div>

      @if ($latestAssessment)
        <div style="display:flex; justify-content:space-between; align-items:center; font-size:13px; color:var(--muted); padding:0 4px;">
          <span>Completed {{ \Carbon\Carbon::parse($latestAssessment->completed_at)->format('d M Y') }}</span>
          <a href="{{ route('assessments.create') }}" style="font-weight:700; color:var(--accent);">Retake assessment →</a>
        </div>
      @endif
    </aside>
  </div>
@endsection