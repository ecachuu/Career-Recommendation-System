<!-- =========================================================
       STEP 4: REVIEW & SUBMIT (Evidence-Only Calibration)
       ========================================================= -->

  {{-- `id="step3"` is Part 4; starts `hidden` until the student reaches the final review step --}}
  <section id="step3" class="step-view hidden">

    {{-- Small uppercase green label --}}
    <div class="section-kicker">Part 4 · Review & Submit</div>

    {{-- Main heading for Part 4 --}}
    <h1 class="section-title">Review skill evidence & submit</h1>

    {{-- Subtitle explaining that the user can review GitHub matches before generating WSM recommendations --}}
    <p class="section-sub">Confirm your questionnaire completion and review any GitHub-matched skills before generating recommendations.</p>

    {{-- Top 2-column completion summary cards (Career Interest & Skill Proficiency) --}}
    <div class="summary-strip">

      {{-- Left summary tile: shows how many of the 10 Career Interest questions were answered --}}
      <div class="summary-tile">
        <div>
          <strong>Career Interest</strong>
          {{-- JS updates `id="revIntStatus"` to e.g. "10 / 10 completed" --}}
          <span id="revIntStatus">0 / {{ $interestQuestions->count() }} completed</span>
        </div>
        {{-- Clicking "Edit" jumps straight back to Part 1 (`goStep(0)`) --}}
        <button type="button" class="btn-link" onclick="goStep(0)">Edit</button>
      </div>

      {{-- Right summary tile: shows how many of the 18 Skill Proficiency questions were answered --}}
      <div class="summary-tile">
        <div>
          <strong>Skill Proficiency</strong>
          {{-- JS updates `id="revSkillStatus"` to e.g. "18 / 18 completed" --}}
          <span id="revSkillStatus">0 / {{ $skillQuestions->count() }} completed</span>
        </div>
        {{-- Clicking "Edit all" jumps straight back to Part 3 (`goStep(2)`) --}}
        <button type="button" class="btn-link" onclick="goStep(2)">Edit all</button>
      </div>

    </div>

    {{-- White card showing GitHub Skill Evidence & calibration dropdowns --}}
    <div class="card-box">
      <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:8px; margin-bottom:8px;">
        <div>
          <h3>GitHub Skill Evidence</h3>
          {{-- JS fills `id="revGhSubtitle"` with "Connected as @username..." or "No GitHub profile connected." --}}
          <p id="revGhSubtitle" style="font-size:13px; color:var(--muted); margin-top:2px;"></p>
        </div>
        {{-- Lets the user jump back to Part 2 (`goStep(1)`) to refresh or change their GitHub username --}}
        <button type="button" class="btn-link" onclick="goStep(1)">Manage / Refresh GitHub</button>
      </div>

      {{-- Empty container (`id="ghCalibrationList"`): JS's `renderReviewView()` draws one comparison card
           for each GitHub-detected skill (both questionnaire skills AND optional extra GitHub skills) --}}
      <div id="ghCalibrationList"></div>
    </div>

    {{-- Red validation error banner (`id="submitError"`): shown if the student clicks Submit with unanswered questions --}}
    <div id="submitError" class="error-banner"></div>

    {{-- Bottom action bar --}}
    <div class="footer-bar">
      {{-- Returns to Part 3 (Skill Proficiency) --}}
      <button type="button" class="btn btn-outline" onclick="goStep(2)">← Back to Skills</button>

      {{-- Calls `submitAssessment()` in JS, which checks all 28 answers are complete,
           injects hidden `<input>` tags into `#finalAssessmentForm`, and submits POST `/assessments` --}}
      <button type="button" class="btn btn-primary" onclick="submitAssessment()">Generate Recommendations →</button>
    </div>

  </section>