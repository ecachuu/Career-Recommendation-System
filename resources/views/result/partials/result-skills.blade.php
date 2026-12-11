<section id="tab-skills" class="tab-panel hidden">
  <div style="margin-bottom:16px;">
    <h2 style="font-size:22px;">Skills Mentioned in Recommended Careers' Job Postings</h2>
    <p style="font-size:13px; color:var(--muted); margin-top:3px;">Pick one of your top 3 matches to see which skills appear most often across collected postings.</p>
  </div>
  <div class="pill-switch" id="postingPills"></div>
  <div class="skills-board" id="postingBoard"></div>
</section>

<script>
  function renderPostings() {
    document.getElementById('postingPills').innerHTML = topThree.map(r => `
      <button type="button" class="role-tab ${r.id === selectedPostingId ? 'active' : ''}" onclick="selectedPostingId=${r.id}; renderPostings();">
        #${r.rank} ${r.name}
      </button>
    `).join('');

    const role = topThree.find(r => r.id === selectedPostingId) || topThree[0];
    if (!role) return;

    document.getElementById('postingBoard').innerHTML = `
      <div style="display:flex; justify-content:space-between; align-items:baseline; flex-wrap:wrap; gap:8px; margin-bottom:16px;">
        <div>
          <div class="kicker">${role.branch}</div>
          <h3 style="font-size:22px;">${role.name}</h3>
        </div>
        <span style="font-size:12px; color:var(--muted);">Based on <strong>${role.p6m}</strong> postings (last 6 months)</span>
      </div>
      ${role.skills.map((s, i) => `
        <div class="skill-bar-row">
          <span class="s-num">0${i + 1}</span>
          <span class="s-name">${s.name}</span>
          <div class="s-track"><div class="s-fill" style="width:${s.weight}%"></div></div>
          <span class="s-pct">${s.weight}%</span>
        </div>
      `).join('')}
    `;
  }
</script>