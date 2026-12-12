<!-- =========================================================
       STEP 1: CAREER INTEREST (10 Questions, Scale 1 to 5)
       ========================================================= -->

  {{-- <section> groups Part 1 as its own page view.
       `id="step0"` lets JavaScript's `goStep(0)` show this section and hide steps 1, 2, and 3 --}}
  <section id="step0" class="step-view">

    {{-- Small uppercase green label above the main title --}}
    <div class="section-kicker">Part 1 · Career Interest</div>

    {{-- Main heading for Part 1 --}}
    <h1 class="section-title">How much would you enjoy this work?</h1>

    {{-- Short instruction subtitle explaining the 1–5 rating scale --}}
    <p class="section-sub">Rate each activity from 1 (Not at all) to 5 (Very much).</p>

    {{-- Empty container (`id="interestList"`): JavaScript's `renderInterestView()` loops through
         `$interestQuestions` and injects all 10 question cards + 1–5 rating buttons right here --}}
    <div class="statement-list" id="interestList"></div>

    {{-- Bottom navigation bar inside Part 1 --}}
    <div class="footer-bar">
      {{-- Live counter (`id="interestStatus"`): JS updates this from "0 / 10 answered" up to "10 / 10 answered" --}}
      <span style="font-size:13px; color:var(--muted);" id="interestStatus">0 / {{ $interestQuestions->count() }} answered</span>

      {{-- `type="button"` prevents accidental form submission; `onclick="goStep(1)"` switches to Part 2 (GitHub) --}}
      <button type="button" class="btn btn-primary" onclick="goStep(1)">Next: GitHub Connection →</button>
    </div>

  </section>