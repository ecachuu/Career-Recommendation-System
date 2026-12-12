{{-- Tells the browser this is a modern HTML5 document --}}
<!DOCTYPE html>
{{-- Root HTML container; lang="en" helps browsers and screen readers know the page language --}}
<html lang="en">

{{-- <head> holds invisible page settings, fonts, security tokens, and CSS links (not shown on screen) --}}
<head>
  {{-- Supports special characters like arrows (→) and bullet dots (·) properly --}}
  <meta charset="UTF-8">
  {{-- Makes the layout scale properly on mobile phones, tablets, and laptops --}}
  <meta name="viewport" content="width=device-width, initial-scale=1.0">

  {{-- CSRF token read by JavaScript fetch() headers when calling /assessments/github/connect --}}
  <meta name="csrf-token" content="{{ csrf_token() }}">

  {{-- Text shown in the browser tab --}}
  <title>Career Assessment — CareerCompass</title>

  {{-- Google Fonts: Manrope for headings, DM Sans for body text --}}
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@600;700;800&display=swap" rel="stylesheet">

  {{-- External stylesheet stored in public/css/assessment.css --}}
  <link rel="stylesheet" href="{{ asset('css/assessment.css') }}">
</head>

{{-- <body> holds everything visible on the webpage --}}
<body>

  {{-- Sticky Topbar with Brand, Step Counter, 4 Step Pills, and Progress Bar --}}
  <header class="topbar">
    {{-- Top row: logo on the left, "Part 1 of 4" counter on the right --}}
    <div class="topbar-inner">
  {{-- Clicking the logo takes the student back to their Assessment History list --}}
    <a class="brand" href="{{ route('dashboard') }}"><span class="brand-dot">CC</span><span>career<em>compass</em></span></a>
    <div style="display:flex; align-items:center; gap:12px;">
    {{-- id="topCounter" lets JavaScript update "Part 1 of 4" to "Part 2 of 4", etc. --}}
    <span style="font-size:13px; color:var(--muted);" id="topCounter">Part 1 of 4</span>
    {{-- Saves partial answers as an 'in_progress' draft and exits back to Assessment History --}}
    <button type="button" class="btn btn-outline" style="padding:8px 14px; font-size:13px;" onclick="saveAndExit()">Save & Exit</button>
  </div>
</div>

    {{-- The 4 clickable step pills; onclick="goStep(0)" calls our JS function to switch steps --}}
    <div class="step-tabs" id="stepTabs">
      <button type="button" class="step-tab active" onclick="goStep(0)">1. Career Interest</button>
      <button type="button" class="step-tab" onclick="goStep(1)">2. GitHub Connection</button>
      <button type="button" class="step-tab" onclick="goStep(2)">3. Skill Proficiency</button>
      <button type="button" class="step-tab" onclick="goStep(3)">4. Review & Submit</button>
    </div>

    {{-- Thin horizontal bar whose green fill grows from 25% -> 50% -> 75% -> 100% --}}
    <div class="progress-track"><div class="progress-fill" id="progressFill"></div></div>
  </header>

  {{-- Main centered content column --}}
  <main class="main">

    {{-- Server-side Laravel validation errors (shown if AssessmentController@store rejects incomplete answers) --}}
    @if ($errors->any())
      <div class="alert-error">
        <strong>Please check your answers:</strong>
        <ul style="margin:6px 0 0 18px;">
          @foreach (array_unique($errors->all()) as $error)
            <li>{{ $error }}</li>
          @endforeach
        </ul>
      </div>
    @endif

    {{-- Hidden Form submitted in Part 4: JS dynamically injects answers[question_id] & optional extra_skills[skill_id] --}}
    <form id="finalAssessmentForm" action="{{ route('assessments.store') }}" method="POST">
    {{-- Required Laravel CSRF protection field for form submissions --}}
    @csrf
    {{-- Records when the student opened the assessment page --}}
    <input type="hidden" name="started_at" value="{{ $startedAt }}">
    {{-- Holds the existing draft's assessment_id if the student is resuming an 'in_progress' assessment --}}
    <input type="hidden" name="draft_id" value="{{ $draftAssessment->assessment_id ?? '' }}">
    {{-- Empty container where JavaScript injects <input type="hidden" name="answers[id]" value="score"> --}}
    <div id="hiddenAnswerInputs"></div>
  </form>

    {{-- Modular 4-Step Wizard Partials (stored in resources/views/assessments/partials/) --}}
    @include('assessments.partials.step-interest')
    @include('assessments.partials.step-github')
    @include('assessments.partials.step-skills')
    @include('assessments.partials.step-review')

  </main>

  <script>
    /* ============================================================================
1. DATA PASSED FROM LARAVEL CONTROLLER (AssessmentController@create)
       ============================================================================ */
    // Convert PHP collections passed from AssessmentController@create into JavaScript arrays/objects
    const interestQuestions = @json($interestQuestions); // 10 Career Interest questions from PostgreSQL
    const skillQuestions    = @json($skillQuestions);    // 18 Skill Proficiency questions from PostgreSQL
    const savedAnswers      = @json($savedAnswers ?? []); // Pre-filled answers if resuming an 'in_progress' draft
    const oldAnswers        = @json(old('answers', [])); // Restores answers if backend validation fails
    const oldExtraSkills    = @json(old('extra_skills', []));

    // Pre-load existing GitHub profile & pending skill_evidences if the student already connected GitHub
    let githubProfile = @json($githubProfile ? [
        'username'  => $githubProfile->github_username,
        'evidences' => $githubEvidences,
    ] : null);

    // Laravel named routes & CSRF token for AJAX fetch() calls & Save Draft form action
    const CONNECT_URL    = "{{ route('assessments.github.connect') }}";
    const REFRESH_URL    = "{{ route('assessments.github.refresh') }}";
    const SAVE_DRAFT_URL = "{{ route('assessments.save-draft') }}";
    const CSRF_TOKEN     = document.querySelector('meta[name="csrf-token"]').getAttribute('content');

    /* ============================================================================
2. RATING SCALES & IN-MEMORY STATE
       ============================================================================ */
    // Rating scale labels for Part 1 (1–5) and Part 3/4 (0–5)
    const interestScale = ['1 · Not at all', '2 · Slightly', '3 · Moderately', '4 · Very', '5 · Extremely'];
    const skillScale = [
      { val: 0, short: '0 · No experience', detail: 'Haven’t tried this yet' },
      { val: 1, short: '1 · Beginner',      detail: 'Tried once or twice in class or a tutorial' },
      { val: 2, short: '2 · Developing',    detail: 'Can do basic tasks with guidance' },
      { val: 3, short: '3 · Competent',     detail: 'Can build or use this on my own' },
      { val: 4, short: '4 · Proficient',    detail: 'Comfortable using this in projects' },
      { val: 5, short: '5 · Advanced',      detail: 'Confident enough to guide others' }
    ];

    // In-memory state dictionaries (remembers clicked answers across all 4 tabs without reloading)
    const answers = {};             // Keyed by question_id (28 questionnaire answers)
    const initialSkillRatings = {}; // Snapshot of Part 3 rating so Part 4 can show "Adjusted" if changed
    const extraSkillRatings = {};   // Keyed by skill_id (optional ratings for GitHub languages outside the 18 questions)

    // Load saved draft answers first, then override with oldAnswers if Laravel redirected back after a validation error
    Object.entries({ ...savedAnswers, ...oldAnswers }).forEach(([qId, val]) => {
      answers[Number(qId)] = Number(val);
      initialSkillRatings[Number(qId)] = Number(val);
    });

    Object.entries(oldExtraSkills).forEach(([skillId, val]) => {
      if (val !== '' && val !== null) {
        extraSkillRatings[Number(skillId)] = Number(val);
      }
    });

    // Submits partial answers to AssessmentController@saveDraft and redirects back to Assessment History
    function saveAndExit() {
      syncHiddenInputs();
      const form = document.getElementById('finalAssessmentForm');
      form.action = SAVE_DRAFT_URL;
      form.submit();
    }

    let currentStep = 0;     // Active wizard tab (0 = Part 1, 1 = Part 2, 2 = Part 3, 3 = Part 4)
    let currentSkillIdx = 0; // Active question index inside Part 3 (0 to 17)

    /* ============================================================================
       3. HELPER FUNCTIONS
       ============================================================================ */
    // Converts numeric score (e.g., 2) into text label ("2 · Developing")
    function getScaleLabel(val) {
      if (val === undefined || val === null) return 'Not rated yet';
      const found = skillScale.find(s => s.val === Number(val));
      return found ? found.short : `${val}`;
    }

    // Separates "(For example: ...)" from the main question prompt for cleaner typography
    function splitQuestionText(raw) {
      const idx = raw.indexOf('(For example:');
      if (idx === -1) return { main: raw, example: '' };
      return {
        main: raw.slice(0, idx).trim(),
        example: raw.slice(idx).replace(/^\(|\)$/g, '').trim()
      };
    }

    // Rebuilds hidden <input name="answers[id]"> and <input name="extra_skills[skill_id]"> inside #finalAssessmentForm
    function syncHiddenInputs() {
      const holder = document.getElementById('hiddenAnswerInputs');
      const answerInputs = Object.entries(answers).map(([qId, val]) =>
        `<input type="hidden" name="answers[${qId}]" value="${val}">`
      );
      const extraInputs = Object.entries(extraSkillRatings)
        .filter(([, val]) => val !== '' && val !== null && val !== undefined)
        .map(([skillId, val]) => `<input type="hidden" name="extra_skills[${skillId}]" value="${val}">`);

      holder.innerHTML = [...answerInputs, ...extraInputs].join('');
    }

    /* ============================================================================
       4. STEP NAVIGATION (Switches between Part 1, Part 2, Part 3, and Part 4)
       ============================================================================ */
    // Switches visible section (step0..step3), updates top pills & progress bar width
    function goStep(n) {
      currentStep = n;
      document.querySelectorAll('.step-view').forEach((el, i) => el.classList.toggle('hidden', i !== n));
      document.querySelectorAll('.step-tab').forEach((btn, i) => {
        btn.classList.toggle('active', i === n);
        btn.classList.toggle('done', i < n);
      });
      document.getElementById('topCounter').textContent = `Part ${n + 1} of 4`;
      document.getElementById('progressFill').style.width = ((n + 1) * 25) + '%';
      if (n === 1) renderGithubBox();
      if (n === 2) renderSkillView();
      if (n === 3) renderReviewView();
      window.scrollTo({ top: 0, behavior: 'smooth' });
    }

    /* ============================================================================
       5. PART 1: CAREER INTEREST (10 Questions, Scale 1–5)
       ============================================================================ */
    // Renders all 10 Career Interest cards in Part 1
    function renderInterestView() {
      document.getElementById('interestList').innerHTML = interestQuestions.map((q, i) => {
        const val = answers[q.question_id];
        return `
          <div class="statement-card ${val ? 'answered' : ''}">
            <div class="statement-text">${i + 1}. ${q.question_text}</div>
            <div class="scale-row">
              ${interestScale.map((lbl, idx) => {
                const score = idx + 1;
                return `<button type="button" class="scale-opt ${val === score ? 'selected' : ''}" onclick="setInterest(${q.question_id}, ${score})">${lbl}</button>`;
              }).join('')}
            </div>
          </div>
        `;
      }).join('');
      const done = interestQuestions.filter(q => answers[q.question_id] !== undefined).length;
      document.getElementById('interestStatus').textContent = `${done} / ${interestQuestions.length} answered`;
      syncHiddenInputs();
    }

    // Saves clicked 1–5 Career Interest rating and refreshes the buttons
    function setInterest(questionId, score) {
      answers[questionId] = score;
      renderInterestView();
    }

    /* ============================================================================
       6. PART 2: GITHUB CONNECTION (AJAX / fetch without reloading the page)
       ============================================================================ */
    // Renders either the GitHub username form OR the connected Changed Files table in Part 2
    function renderGithubBox() {
      const formArea = document.getElementById('ghFormArea');
      const connArea = document.getElementById('ghConnectedArea');
      if (!githubProfile) {
        formArea.classList.remove('hidden');
        connArea.classList.add('hidden');
        return;
      }

      formArea.classList.add('hidden');
      connArea.classList.remove('hidden');
      const totalFiles = githubProfile.evidences.reduce((sum, e) => sum + Number(e.changed_file_count), 0);

      connArea.innerHTML = `
        <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px;">
          <div>
            <strong>Connected: @${githubProfile.username}</strong>
            <p style="font-size:13px; color:var(--muted);">${totalFiles} changed files analysed across public repositories</p>
          </div>
          <div style="display:flex; gap:8px;">
            <button type="button" class="btn btn-outline" id="btnGhRefresh" onclick="refreshGithub()">Refresh GitHub</button>
            <button type="button" class="btn btn-outline" onclick="switchGithubUser()">Change username</button>
          </div>
        </div>
        ${githubProfile.evidences.length > 0 ? `
          <table class="clean-table">
            <thead><tr><th>Canonical Skill</th><th>Changed Files</th><th>Share (%)</th></tr></thead>
            <tbody>
              ${githubProfile.evidences.map(e => `
                <tr>
                  <td>${e.skill_name}</td>
                  <td>${e.changed_file_count}</td>
                  <td>${Number(e.changed_file_percentage).toFixed(1)}%</td>
                </tr>
              `).join('')}
            </tbody>
          </table>
        ` : `<div class="note-strip">No matching programming language files were found in recent public commits.</div>`}
      `;
    }

    // Reveals the username input form when the user clicks "Change username"
    function switchGithubUser() {
      document.getElementById('ghFormArea').classList.remove('hidden');
      document.getElementById('ghConnectedArea').classList.add('hidden');
    }

    // Sends POST /assessments/github/connect via fetch() without reloading the page (preserves Part 1 answers)
    async function connectGithub() {
      const username = document.getElementById('ghUsername').value.trim();
      const errEl = document.getElementById('ghError');
      const btn = document.getElementById('btnGhConnect');
      errEl.textContent = '';

      if (!username) {
        errEl.textContent = 'Please enter a GitHub username.';
        return;
      }

      btn.disabled = true;
      btn.textContent = 'Analysing commits...';

      try {
        const res = await fetch(CONNECT_URL, {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-CSRF-TOKEN': CSRF_TOKEN
          },
          body: JSON.stringify({ github_username: username })
        });
        const data = await res.json();

        if (!res.ok || !data.ok) {
          errEl.textContent = data.message || 'Unable to connect GitHub profile.';
        } else {
          githubProfile = { username: data.github_username, evidences: data.evidences };
          renderGithubBox();
        }
      } catch (e) {
        errEl.textContent = 'Network error while connecting to GitHub.';
      } finally {
        btn.disabled = false;
        btn.textContent = 'Connect GitHub';
      }
    }

    // Re-runs GitHub analysis for the already-connected username via POST /assessments/github/refresh
    async function refreshGithub() {
      const errEl = document.getElementById('ghError');
      const btn = document.getElementById('btnGhRefresh');
      errEl.textContent = '';
      if (btn) { btn.disabled = true; btn.textContent = 'Refreshing...'; }

      try {
        const res = await fetch(REFRESH_URL, {
          method: 'POST',
          headers: {
            'Accept': 'application/json',
            'X-CSRF-TOKEN': CSRF_TOKEN
          }
        });
        const data = await res.json();
        if (!res.ok || !data.ok) {
          errEl.textContent = data.message || 'Unable to refresh GitHub profile.';
        } else {
          githubProfile = { username: data.github_username, evidences: data.evidences };
          renderGithubBox();
        }
      } catch (e) {
        errEl.textContent = 'Network error while refreshing GitHub.';
      } finally {
        if (btn) { btn.disabled = false; btn.textContent = 'Refresh GitHub'; }
      }
    }

    /* ============================================================================
       7. PART 3: SKILL PROFICIENCY (18 Questions shown one-by-one, Scale 0–5)
       ============================================================================ */
    // Renders the 1–18 jump bar and active Skill Proficiency question card in Part 3
    function renderSkillView() {
      document.getElementById('skillJumpBar').innerHTML = skillQuestions.map((q, i) => {
        const hasAns = answers[q.question_id] !== undefined;
        return `<button type="button" class="jump-dot ${hasAns ? 'answered' : ''} ${i === currentSkillIdx ? 'current' : ''}" onclick="jumpSkill(${i})">${i + 1}</button>`;
      }).join('');

      const q = skillQuestions[currentSkillIdx];
      const parts = splitQuestionText(q.question_text);
      const val = answers[q.question_id];

      document.getElementById('skillCard').innerHTML = `
        <div class="skill-meta">Question ${currentSkillIdx + 1} of ${skillQuestions.length} · ${q.skill_name ?? 'Technical Skill'}</div>
        <div class="skill-q-main">${parts.main}</div>
        ${parts.example ? `<div class="skill-q-example">${parts.example}</div>` : '<div style="margin-bottom:18px;"></div>'}
        <div class="option-stack">
          ${skillScale.map(opt => `
            <button type="button" class="option-row ${val === opt.val ? 'selected' : ''}" onclick="setSkill(${q.question_id}, ${opt.val})">
              <span class="radio-circle"></span>
              <span class="option-label"><strong>${opt.short}</strong> — <span>${opt.detail}</span></span>
            </button>
          `).join('')}
        </div>
      `;

      document.getElementById('btnSkillPrev').disabled = currentSkillIdx === 0;
      document.getElementById('btnSkillNext').textContent = currentSkillIdx === skillQuestions.length - 1 ? 'Review & Submit' : 'Next';
    }

    // Jumps directly to question `idx` when clicking a numbered 1..18 pill
    function jumpSkill(idx) {
      currentSkillIdx = idx;
      renderSkillView();
    }

    // Saves a Part 3 skill rating (0..5) into both `answers` and `initialSkillRatings`
    function setSkill(questionId, val) {
      answers[questionId] = val;
      initialSkillRatings[questionId] = val;
      syncHiddenInputs();
      renderSkillView();
    }

    // Moves forward (+1) or backward (-1) through the 18 skill questions
    function moveSkill(dir) {
      if (dir > 0 && currentSkillIdx === skillQuestions.length - 1) {
        goStep(3);
        return;
      }
      currentSkillIdx = Math.max(0, Math.min(skillQuestions.length - 1, currentSkillIdx + dir));
      renderSkillView();
    }

    /* ============================================================================
       8. PART 4: REVIEW & SUBMIT (Evidence-Only Calibration + Final Form Submit)
       ============================================================================ */
    // Updates final rating when student manually adjusts a questionnaire skill in Part 4
    function updateFinalSkillRating(questionId, newVal) {
      answers[questionId] = Number(newVal);
      syncHiddenInputs();
      renderReviewView();
    }

    // Updates optional user-confirmed rating for extra GitHub skills (e.g., PHP, C++, Swift) not in the 18 questions
    function updateExtraSkillRating(skillId, newVal) {
      if (newVal === '') {
        delete extraSkillRatings[Number(skillId)];
      } else {
        extraSkillRatings[Number(skillId)] = Number(newVal);
      }
      syncHiddenInputs();
      renderReviewView();
    }

    // Renders Part 4 completion summary and splits GitHub evidence into 2 clear sections:
    // 1) Skills already in the 18-question list (for rating calibration)
    // 2) Additional GitHub languages not in the 18-question list (optional add-ons)
    function renderReviewView() {
      const intDone = interestQuestions.filter(q => answers[q.question_id] !== undefined).length;
      const sklDone = skillQuestions.filter(q => answers[q.question_id] !== undefined).length;
      document.getElementById('revIntStatus').textContent = `${intDone} / ${interestQuestions.length} completed`;
      document.getElementById('revSkillStatus').textContent = `${sklDone} / ${skillQuestions.length} completed`;

      const subtitle = document.getElementById('revGhSubtitle');
      const container = document.getElementById('ghCalibrationList');

      if (!githubProfile || !githubProfile.evidences || githubProfile.evidences.length === 0) {
        subtitle.textContent = githubProfile
          ? `Connected as @${githubProfile.username} (no matching skills detected in recent public commits).`
          : 'No GitHub profile connected.';
        container.innerHTML = `<div class="note-strip" style="margin-top:0;">Your self-reported skill ratings will be used directly to calculate your recommendations.</div>`;
        document.getElementById('submitError').textContent = '';
        return;
      }

      subtitle.textContent = `Connected as @${githubProfile.username}. Review your repository activity (Oliveira, 2023) below.`;

      // Split GitHub evidences into Group 1 (matched to 18 questions) and Group 2 (extra GitHub skills)
      const matchedEvidences = [];
      const extraEvidences   = [];

      githubProfile.evidences.forEach(ev => {
        const q = skillQuestions.find(item => Number(item.skill_id) === Number(ev.skill_id));
        if (q) {
          matchedEvidences.push({ ev, q });
        } else {
          extraEvidences.push(ev);
        }
      });

      let html = '';

      // --- GROUP 1: Questionnaire Skills Found on GitHub (Calibration) ---
      html += `
        <div style="margin-top:16px; padding-top:16px; border-top:1px solid var(--border);">
          <div style="font-size:12px; font-weight:700; text-transform:uppercase; letter-spacing:.06em; color:var(--primary); margin-bottom:4px;">
            1. Calibrate Your Self-Rated Skills (${matchedEvidences.length})
          </div>
          <p style="font-size:13px; color:var(--muted); margin-bottom:12px;">
            These skills appeared in both your Part 3 questionnaire and your GitHub commits. Compare your initial rating against your GitHub activity and adjust if needed.
          </p>
      `;

      if (matchedEvidences.length === 0) {
        html += `<div class="note-strip" style="margin-top:0;">None of your 18 questionnaire skills were detected in recent commits.</div>`;
      } else {
        html += matchedEvidences.map(({ ev, q }) => {
          const initialVal = initialSkillRatings[q.question_id];
          const finalVal = answers[q.question_id];
          const wasAdjusted = initialVal !== undefined && finalVal !== undefined && initialVal !== finalVal;

          return `
            <div class="cal-item">
              <div class="cal-skill">
                ${ev.skill_name}
                ${wasAdjusted ? '<span class="badge-adjusted">Adjusted</span>' : ''}
              </div>
              <div class="cal-compare">
                <div class="cal-col">
                  <small>GitHub Changed Files</small>
                  <strong>${ev.changed_file_count} files (${Number(ev.changed_file_percentage).toFixed(1)}%)</strong>
                </div>
                <div class="cal-col">
                  <small>Your initial rating</small>
                  <strong>${getScaleLabel(initialVal)}</strong>
                </div>
                <div class="cal-col">
                  <small>Final rating to submit</small>
                  <select onchange="updateFinalSkillRating(${q.question_id}, this.value)">
                    <option value="" ${finalVal === undefined ? 'selected' : ''} disabled>Select rating</option>
                    ${skillScale.map(s => `
                      <option value="${s.val}" ${finalVal === s.val ? 'selected' : ''}>${s.short}</option>
                    `).join('')}
                  </select>
                </div>
              </div>
            </div>
          `;
        }).join('');
      }
      html += `</div>`;

      // --- GROUP 2: Extra Skills Detected on GitHub (Optional Add-Ons) ---
      html += `
        <div style="margin-top:22px; padding-top:18px; border-top:1px solid var(--border);">
          <div style="font-size:12px; font-weight:700; text-transform:uppercase; letter-spacing:.06em; color:var(--accent); margin-bottom:4px;">
            2. Additional Languages Detected on GitHub (${extraEvidences.length})
          </div>
          <p style="font-size:13px; color:var(--muted); margin-bottom:12px;">
            These languages were found in your GitHub repositories but weren’t part of the 18-skill questionnaire. Optionally rate your proficiency to include them in your career match score.
          </p>
      `;

      if (extraEvidences.length === 0) {
        html += `<div class="note-strip" style="margin-top:0;">No additional languages outside the 18-skill list were detected.</div>`;
      } else {
        html += extraEvidences.map(ev => {
          const extraVal = extraSkillRatings[Number(ev.skill_id)];
          const isIncluded = extraVal !== undefined;

          return `
            <div class="cal-item" style="border-left:3px solid ${isIncluded ? 'var(--primary)' : 'var(--border)'};">
              <div class="cal-skill">
                ${ev.skill_name}
                ${isIncluded
                  ? '<span class="badge-adjusted">Included in Score</span>'
                  : '<span class="badge-adjusted" style="background:var(--subtle); color:var(--muted);">Optional · Not Included</span>'}
              </div>
              <div class="cal-compare">
                <div class="cal-col">
                  <small>GitHub Changed Files</small>
                  <strong>${ev.changed_file_count} files (${Number(ev.changed_file_percentage).toFixed(1)}%)</strong>
                </div>
                <div class="cal-col">
                  <small>Source</small>
                  <strong>Detected via GitHub only</strong>
                </div>
                <div class="cal-col">
                  <small>Add rating to score? (Optional)</small>
                  <select onchange="updateExtraSkillRating(${ev.skill_id}, this.value)">
                    <option value="" ${!isIncluded ? 'selected' : ''}>Skip · Don’t include</option>
                    ${skillScale.map(s => `
                      <option value="${s.val}" ${extraVal === s.val ? 'selected' : ''}>${s.short}</option>
                    `).join('')}
                  </select>
                </div>
              </div>
            </div>
          `;
        }).join('');
      }
      html += `</div>`;

      container.innerHTML = html;
      document.getElementById('submitError').textContent = '';
    }

    // Validates all 28 questions are answered before submitting POST /assessments
    function submitAssessment() {
      const totalExpected = interestQuestions.length + skillQuestions.length;
      const totalAnswered = Object.keys(answers).length;

      if (totalAnswered < totalExpected) {
        document.getElementById('submitError').textContent =
          `Please complete all ${totalExpected} questions before submitting (${totalExpected - totalAnswered} remaining).`;
        return;
      }

      syncHiddenInputs();
      document.getElementById('finalAssessmentForm').submit();
    }

    // Initial render when page opens on Part 1
    renderInterestView();
    renderGithubBox();
    renderSkillView();
  </script>
</body>
</html>