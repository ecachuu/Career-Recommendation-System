<section id="tab-explore" class="tab-panel hidden">
  <div style="margin-bottom:16px;">
    <h2 style="font-size:22px;">Explore All {{ $allRolesPayload->count() }} IT Career Roles</h2>
    <p style="font-size:13px; color:var(--muted); margin-top:3px;">Select any role to view its core skills, fit breakdown, and 6-month / 7-day job-posting counts.</p>
  </div>
  <div class="explore-split">
    <div class="role-nav" id="roleNav"></div>
    <article class="role-stage" id="roleStage"></article>
  </div>
</section>

<script>
  function renderExplore() {
    document.getElementById('roleNav').innerHTML = allRoles.map(r => `
      <button type="button" class="role-nav-btn ${r.id === selectedExploreId ? 'active' : ''}" onclick="selectedExploreId=${r.id}; renderExplore();">
        <div><strong>${r.name}</strong><small>${r.branch}</small></div>
        <b>${r.fit}%</b>
      </button>
    `).join('');

    const r = allRoles.find(item => item.id === selectedExploreId) || allRoles[0];
    if (!r) return;

    document.getElementById('roleStage').innerHTML = `
      <div class="kicker">${r.branch} · Rank #${r.rank}</div>
      <h2 style="font-size:28px; margin-bottom:8px;">${r.name}</h2>
      <p style="font-size:14px; color:var(--muted);">${r.desc}</p>
      <div class="stage-stats">
        <div class="stage-stat"><small>Overall Fit</small><strong>${r.fit}%</strong></div>
        <div class="stage-stat"><small>Skill / Interest</small><strong>${r.skill}% / ${r.interest}%</strong></div>
        <div class="stage-stat"><small>Postings (6 Months)</small><strong>${r.p6m}</strong></div>
        <div class="stage-stat"><small>Postings (Last 7 Days)</small><strong style="color:var(--coral);">${r.p7d}</strong></div>
      </div>
      <strong style="font-size:13px;">Core Canonical Skills</strong>
      <div class="mini-chips" style="margin-top:10px;">
        ${r.skills.map(s => `<span class="mini-chip">${s.name}</span>`).join('')}
      </div>
    `;
  }
</script>