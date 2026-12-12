<!-- =========================================================
       STEP 3: SKILL PROFICIENCY (18 Questions, Scale 0 to 5)
       ========================================================= -->

  {{-- `id="step2"` is Part 3; starts `hidden` until the student reaches Step 3 --}}
  <section id="step2" class="step-view hidden">

    {{-- Small uppercase green label --}}
    <div class="section-kicker">Part 3 · Skill Proficiency</div>

    {{-- Main heading for Part 3 --}}
    <h1 class="section-title">Rate your experience with each skill</h1>

    {{-- Tells the student to self-rate honestly --}}
    <p class="section-sub">Answer based on your own experience.</p>

    {{-- Numbered 1–18 jump bar (`id="skillJumpBar"`): JS renders 18 clickable pills so the user can jump to any question --}}
    <div class="jump-bar" id="skillJumpBar"></div>

    {{-- Active single-question card (`id="skillCard"`): JS renders the current question (`currentSkillIdx`)
         along with its "(For example: ...)" hint and the 6 radio-style options (0 to 5) --}}
    <div class="skill-card" id="skillCard"></div>

    {{-- Bottom navigation bar for Part 3 --}}
    <div class="footer-bar">
      {{-- Returns to Part 2 (GitHub Connection) --}}
      <button type="button" class="btn btn-outline" onclick="goStep(1)">← GitHub</button>

      {{-- Previous / Next question buttons (`moveSkill(-1)` goes back 1 question; `moveSkill(1)` goes forward 1 question,
           and on question #18 it automatically advances to Part 4 Review & Submit) --}}
      <div style="display:flex; gap:8px;">
        <button type="button" class="btn btn-outline" id="btnSkillPrev" onclick="moveSkill(-1)">Previous</button>
        <button type="button" class="btn btn-primary" id="btnSkillNext" onclick="moveSkill(1)">Next</button>
      </div>
    </div>

  </section>