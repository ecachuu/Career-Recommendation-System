<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

{{-- CSRF token read by JavaScript fetch() headers when calling /assessments/github/connect --}}
<meta name="csrf-token" content="{{ csrf_token() }}">

<title>Career Assessment — CareerCompass</title>

{{-- Google Fonts: Manrope for headings, DM Sans for body text --}}
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@600;700;800&display=swap" rel="stylesheet">

{{-- External stylesheet stored in public/css/assessment.css --}}
<link rel="stylesheet" href="{{ asset('css/assessment.css') }}">
</head>
<body>

{{-- Sticky Topbar with Brand, Step Counter, 4 Step Pills, and Progress Bar --}}
<header class="topbar">
  <div class="topbar-inner">
    <a class="brand" href="{{ route('assessments.index') }}"><span class="brand-dot">CC</span><span>career<em>compass</em></span></a>
    <span style="font-size:13px; color:var(--muted);" id="topCounter">Part 1 of 4</span>
  </div>
  <div class="step-tabs" id="stepTabs">
    <button type="button" class="step-tab active" onclick="goStep(0)">1. Career Interest</button>
    <button type="button" class="step-tab" onclick="goStep(1)">2. GitHub Connection</button>
    <button type="button" class="step-tab" onclick="goStep(2)">3. Skill Proficiency</button>
    <button type="button" class="step-tab" onclick="goStep(3)">4. Review & Submit</button>
  </div>
  <div class="progress-track"><div class="progress-fill" id="progressFill"></div></div>
</header>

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

  {{-- Hidden Form submitted in Part 4: JS dynamically injects <input name="answers[question_id]" value="..."> here --}}
  <form id="finalAssessmentForm" action="{{ route('assessments.store') }}" method="POST">
    @csrf
    <input type="hidden" name="started_at" value="{{ $startedAt }}">
    <div id="hiddenAnswerInputs"></div>
  </form>

  <!-- =========================================================
       STEP 1: CAREER INTEREST (10 Questions, Scale 1 to 5)
       ========================================================= -->
  <section id="step0" class="step-view">
    <div class="section-kicker">Part 1 · Career Interest</div>
    <h1 class="section-title">How much would you enjoy this work?</h1>
    <p class="section-sub">Rate each activity from 1 (Not at all) to 5 (Very much).</p>
    <div class="statement-list" id="interestList"></div>
    <div class="footer-bar">
      <span style="font-size:13px; color:var(--muted);" id="interestStatus">0 / {{ $interestQuestions->count() }} answered</span>
      <button type="button" class="btn btn-primary" onclick="goStep(1)">Next: GitHub Connection →</button>
    </div>
  </section>

  <!-- =========================================================
       STEP 2: GITHUB CONNECTION (Optional AJAX Analysis)
       ========================================================= -->
  <section id="step1" class="step-view hidden">
    <div class="section-kicker">Part 2 · GitHub Connection (Optional)</div>
    <h1 class="section-title">Connect your GitHub account</h1>
    <p class="section-sub">We analyse changed files in your public repositories so you can review your coding evidence before submitting.</p>
    <div class="card-box">
      <div id="ghFormArea">
        <strong>GitHub username</strong>
        <div class="input-group">
          <input type="text" id="ghUsername" placeholder="Enter your GitHub username">
          <button type="button" class="btn btn-primary" id="btnGhConnect" onclick="connectGithub()">Connect GitHub</button>
        </div>
      </div>
      <div id="ghConnectedArea" class="hidden"></div>
      <div id="ghError" class="error-banner"></div>
      <div class="note-strip">Your GitHub activity (Changed Files count & percentage, Oliveira et al., 2023) will be shown at the Review step so you can verify your ratings.</div>
    </div>
    <div class="footer-bar">
      <button type="button" class="btn btn-outline" onclick="goStep(0)">← Back</button>
      <button type="button" class="btn btn-primary" onclick="goStep(2)">Next: Skill Proficiency →</button>
    </div>
  </section>

  <!-- =========================================================
       STEP 3: SKILL PROFICIENCY (18 Questions, Scale 0 to 5)
       ========================================================= -->
  <section id="step2" class="step-view hidden">
    <div class="section-kicker">Part 3 · Skill Proficiency</div>
    <h1 class="section-title">Rate your experience with each skill</h1>
    <p class="section-sub">Answer based on your own experience first. You will review any GitHub matches on the next step.</p>
    <div class="jump-bar" id="skillJumpBar"></div>
    <div class="skill-card" id="skillCard"></div>
    <div class="footer-bar">
      <button type="button" class="btn btn-outline" onclick="goStep(1)">← GitHub</button>
      <div style="display:flex; gap:8px;">
        <button type="button" class="btn btn-outline" id="btnSkillPrev" onclick="moveSkill(-1)">Previous</button>
        <button type="button" class="btn btn-primary" id="btnSkillNext" onclick="moveSkill(1)">Next</button>
      </div>
    </div>
  </section>

  <!-- =========================================================
       STEP 4: REVIEW & SUBMIT (Evidence-Only Calibration)
       ========================================================= -->
  <section id="step3" class="step-view hidden">
    <div class="section-kicker">Part 4 · Review & Submit</div>
    <h1 class="section-title">Review skill evidence & submit</h1>
    <p class="section-sub">Confirm your questionnaire completion and review any GitHub-matched skills before generating recommendations.</p>

    <div class="summary-strip">
      <div class="summary-tile">
        <div>
          <strong>Career Interest</strong>
          <span id="revIntStatus">0 / {{ $interestQuestions->count() }} completed</span>
        </div>
        <button type="button" class="btn-link" onclick="goStep(0)">Edit</button>
      </div>
      <div class="summary-tile">
        <div>
          <strong>Skill Proficiency</strong>
          <span id="revSkillStatus">0 / {{ $skillQuestions->count() }} completed</span>
        </div>
        <button type="button" class="btn-link" onclick="goStep(2)">Edit all</button>
      </div>
    </div>

    <div class="card-box">
      <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:8px; margin-bottom:8px;">
        <div>
          <h3>GitHub Skill Evidence</h3>
          <p id="revGhSubtitle" style="font-size:13px; color:var(--muted); margin-top:2px;"></p>
        </div>
        <button type="button" class="btn-link" onclick="goStep(1)">Manage / Refresh GitHub</button>
      </div>
      <div id="ghCalibrationList"></div>
    </div>

    <div id="submitError" class="error-banner"></div>

    <div class="footer-bar">
      <button type="button" class="btn btn-outline" onclick="goStep(2)">← Back to Skills</button>
      <button type="button" class="btn btn-primary" onclick="submitAssessment()">Generate Recommendations →</button>
    </div>
  </section>

</main>

<script>
  // Convert PHP collections passed from AssessmentController@create into JavaScript arrays/objects
  const interestQuestions = @json($interestQuestions);
  const skillQuestions    = @json($skillQuestions);
  const oldAnswers        = @json(old('answers', [])); // Restores answers if validation fails

  // Pre-load existing GitHub profile & pending skill_evidences if the student already connected GitHub
  let githubProfile = @json($githubProfile ? [
      'username'  => $githubProfile->github_username,
      'evidences' => $githubEvidences,
  ] : null);

  // Laravel named routes & CSRF token for AJAX fetch() calls in Part 2
  const CONNECT_URL = "{{ route('assessments.github.connect') }}";
  const REFRESH_URL = "{{ route('assessments.github.refresh') }}";
  const CSRF_TOKEN  = document.querySelector('meta[name="csrf-token"]').getAttribute('content');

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

  // In-memory state dictionaries keyed by question_id
  const answers = {};             // Final ratings sent to AssessmentController@store
  const initialSkillRatings = {}; // Snapshot of Part 3 rating so Part 4 can show "Adjusted" if changed

  Object.entries(oldAnswers).forEach(([qId, val]) => {
    answers[Number(qId)] = Number(val);
    initialSkillRatings[Number(qId)] = Number(val);
  });

  let currentStep = 0;     // Active wizard tab (0 = Part 1, 1 = Part 2, 2 = Part 3, 3 = Part 4)
  let currentSkillIdx = 0; // Active question index inside Part 3 (0 to 17)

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

  // Rebuilds hidden <input name="answers[id]"> fields inside #finalAssessmentForm before submit
  function syncHiddenInputs() {
    const holder = document.getElementById('hiddenAnswerInputs');
    holder.innerHTML = Object.entries(answers).map(([qId, val]) =>
      `<input type="hidden" name="answers[${qId}]" value="${val}">`
    ).join('');
  }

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

  function setInterest(questionId, score) {
    answers[questionId] = score;
    renderInterestView();
  }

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

  function jumpSkill(idx) {
    currentSkillIdx = idx;
    renderSkillView();
  }

  function setSkill(questionId, val) {
    answers[questionId] = val;
    initialSkillRatings[questionId] = val;
    syncHiddenInputs();
    renderSkillView();
  }

  function moveSkill(dir) {
    if (dir > 0 && currentSkillIdx === skillQuestions.length - 1) {
      goStep(3);
      return;
    }
    currentSkillIdx = Math.max(0, Math.min(skillQuestions.length - 1, currentSkillIdx + dir));
    renderSkillView();
  }

  // Updates final rating when student manually adjusts a skill in Part 4 after viewing GitHub evidence
  function updateFinalSkillRating(questionId, newVal) {
    answers[questionId] = Number(newVal);
    syncHiddenInputs();
    renderReviewView();
  }

  // Renders Part 4 completion summary and GitHub Changed Files comparison cards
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
    } else {
      subtitle.textContent = `Connected as @${githubProfile.username}. Compare your repository activity (Oliveira, 2023) with your initial ratings and adjust if needed.`;
      container.innerHTML = githubProfile.evidences.map(ev => {
        const q = skillQuestions.find(item => Number(item.skill_id) === Number(ev.skill_id));
        if (!q) return '';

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