<section id="tab-method" class="tab-panel hidden">
  <div class="eq-band">
    <div class="eq-node">
      <strong>50%</strong>
      <span>Skill Match</span>
      <small>Your 0–5 skill ratings weighted by job-posting skill frequency</small>
    </div>
    <div class="eq-sign">+</div>
    <div class="eq-node coral">
      <strong>50%</strong>
      <span>Career Interest</span>
      <small>Your 1–5 interest rating for each IT career role</small>
    </div>
    <div class="eq-sign">=</div>
    <div class="eq-node result">
      <strong>100%</strong>
      <span>Final Fit Score</span>
      <small>All {{ $allRolesPayload->count() }} roles ranked to pick your #1 Primary & 2 Alternatives</small>
    </div>
  </div>

  <div class="rule-strip">
    <div class="rule-pill">
      <strong>GitHub Changed Files = Evidence Only</strong>
      <p>Connecting GitHub lets you compare repository file activity against your self-ratings before submitting—it never alters your score automatically.</p>
    </div>
    <div class="rule-pill">
      <strong>Job Postings = Market Context Only</strong>
      <p>6-month and 7-day posting counts show current hiring volume per role without inflating your personal match percentage.</p>
    </div>
  </div>
</section>