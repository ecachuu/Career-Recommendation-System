{{-- Session::get('success') checks if AssessmentController@destroy() or saveDraft() set a one-time flash message:
     return redirect()->route('assessments.index')->with('success', 'Assessment record deleted successfully.');
     If present, $message holds that string and displays the green alert box. --}}
@if ($message = Session::get('success'))
  <div class="flash-success">{{ $message }}</div>
@endif

<div class="page-head">
  <div>
    <h1>Assessment History</h1>
    <p style="font-size:14px; color:var(--muted);">View your past career recommendation reports or resume an in-progress draft.</p>
  </div>
  {{-- Button that navigates to GET /assessments/create (AssessmentController@create) --}}
  <a href="{{ route('assessments.create') }}" class="btn btn-primary">Take Assessment →</a>
</div>

{{-- $assessments is a Laravel Collection passed from AssessmentController@index().
     ->isEmpty() returns true if this logged-in student has 0 rows in the `assessments` table. --}}
@if ($assessments->isEmpty())
  <div class="history-card">
    <div>
      <h3>No assessments completed yet</h3>
      <p style="font-size:14px; color:var(--muted); margin-top:4px;">Complete the 4-step assessment to see your primary and alternative IT career matches.</p>
    </div>
    <a href="{{ route('assessments.create') }}" class="btn btn-primary">Start Now</a>
  </div>
@else
  <div class="history-list">
    {{-- @foreach loops through every assessment record ($a) in $assessments (similar to Java's for-each loop) --}}
    @foreach ($assessments as $a)
      <div class="history-card">
        <div>
          <span style="font-size:12px; color:var(--muted);">
            {{-- Prints the primary key `assessment_id` --}}
            Report #{{ $a->assessment_id }} ·

            {{-- Ternary operator (? :): If `completed_at` is not null, Carbon parses the PostgreSQL timestamp
                 into a readable format like "11 Dec 2026, 07:35 PM". Otherwise, it prints "In Progress (Draft)". --}}
            {{ $a->completed_at ? \Carbon\Carbon::parse($a->completed_at)->format('d M Y, h:i A') : 'In Progress (Draft)' }}
          </span>

          {{-- If this assessment is an unfinished draft, show a helpful status line instead of career matches --}}
          @if ($a->status === 'in_progress')
            <div class="primary-line" style="color:var(--muted);">
              Saved draft — click Resume to continue where you left off
            </div>
          @else
            {{-- $a->primary_career is the #1 ranked role attached inside AssessmentController@index() --}}
            @if ($a->primary_career)
              <div class="primary-line">
                {{-- number_format($val, 1) rounds a decimal like 82.456 to 1 decimal place ("82.5") --}}
                Primary: {{ $a->primary_career->role_name }} ({{ number_format($a->primary_career->final_score, 1) }}%)
              </div>
            @endif

            {{-- $a->alternative_careers holds Rank #2 and Rank #3 roles attached inside AssessmentController@index() --}}
            @if ($a->alternative_careers->count() > 0)
              <div class="alt-line">
                Alternatives:
                @foreach ($a->alternative_careers as $alt)
                  {{ $alt->role_name }} ({{ number_format($alt->final_score, 1) }}%)
                  {{-- $loop->last is true ONLY on the final item of the @foreach loop.
                       So it prints " · " after Alternative 1, and nothing after Alternative 2. --}}
                  @if (!$loop->last) · @endif
                @endforeach
              </div>
            @endif
          @endif
        </div>

        <div class="actions">
          {{-- If the assessment is still 'in_progress', show "Resume" to reopen create.blade.php with ?draft={id}.
               Otherwise, show "View Report" to open the completed career recommendation report. --}}
          @if ($a->status === 'in_progress')
            <a href="{{ route('assessments.create', ['draft' => $a->assessment_id]) }}" class="btn btn-primary">Resume</a>
          @else
            {{-- Navigates to GET /results/{assessment_id} -> ResultController@show($assessmentId) --}}
            <a href="{{ route('results.show', $a->assessment_id) }}" class="btn btn-outline">View Report</a>
          @endif

          {{-- Browsers only support GET and POST in <form method="...">.
               To trigger Route::delete('/assessments/{assessment}'), Laravel requires method="POST"
               combined with @method('DELETE') and @csrf.
               onsubmit="return confirm(...)" shows a browser popup before deleting. --}}
          <form action="{{ route('assessments.destroy', $a->assessment_id) }}" method="POST" onsubmit="return confirm('Delete this assessment report?');">
            @csrf
            @method('DELETE')
            <button type="submit" class="btn btn-danger">Delete</button>
          </form>
        </div>
      </div>
    @endforeach
  </div>
@endif