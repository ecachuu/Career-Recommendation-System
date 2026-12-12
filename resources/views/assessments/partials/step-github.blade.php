<!-- =========================================================
       STEP 2: GITHUB CONNECTION (Optional AJAX Analysis)
       ========================================================= -->

  {{-- `id="step1"` is Part 2; starts with `class="step-view hidden"` so it stays hidden until the user clicks Next --}}
  <section id="step1" class="step-view hidden">

    {{-- Small uppercase green label --}}
    <div class="section-kicker">Part 2 · GitHub Connection (Optional)</div>

    {{-- Main heading for Part 2 --}}
    <h1 class="section-title">Have a GitHub account?</h1>

    {{-- Explains that GitHub analysis is optional and used as evidence in Part 4 --}}
    <p class="section-sub">We analyse changed files in your public repositories so you can review your coding evidence before submitting.</p>

    {{-- White rounded card holding the GitHub username input and results table --}}
    <div class="card-box">

      {{-- State 1 (`id="ghFormArea"`): Shown when no GitHub account is connected yet (or when clicking "Change username") --}}
      <div id="ghFormArea">
        <strong>GitHub username</strong>
        <div class="input-group">
          {{-- Text input (`id="ghUsername"`): JS reads `.value` when you click "Connect GitHub" --}}
          <input type="text" id="ghUsername" placeholder="Enter your GitHub username">

          {{-- Calls `connectGithub()` in JS, which sends a background fetch() POST request to `/assessments/github/connect` --}}
          <button type="button" class="btn btn-primary" id="btnGhConnect" onclick="connectGithub()">Connect GitHub</button>
        </div>

        {{-- Tells user they may skip GitHub connection (hides automatically once connected!) --}}
        <div class="note-strip">You can skip this step if you don't have a GitHub account.</div>
      </div>

      {{-- State 2 (`id="ghConnectedArea"`): Starts hidden; JS reveals this and draws the
           "Connected: @username" header, "Refresh GitHub" button, and Changed Files table --}}
      <div id="ghConnectedArea" class="hidden"></div>

      {{-- Red error text container (`id="ghError"`): displays messages like "GitHub username was not found" --}}
      <div id="ghError" class="error-banner"></div>

      {{-- Red error text container (`id="ghError"`): displays messages like "GitHub username was not found" --}}
      <div id="ghError" class="error-banner"></div>
    </div>

    {{-- Bottom navigation bar: go back to Part 1 (`goStep(0)`) or forward to Part 3 (`goStep(2)`) --}}
    <div class="footer-bar">
      <button type="button" class="btn btn-outline" onclick="goStep(0)">← Back</button>
      <button type="button" class="btn btn-primary" onclick="goStep(2)">Next: Skill Proficiency →</button>
    </div>

  </section>