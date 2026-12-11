<section id="tab-matches" class="tab-panel">
  @if ($primaryCareer)
    <article class="primary-spotlight">
      <div>
        <span class="pill-tag">★ Primary Recommendation · #1 Match</span>
        <h2>{{ $primaryCareer['name'] }}</h2>
        <div class="primary-branch">{{ $primaryCareer['branch'] }}</div>
        <p class="primary-desc">{{ $primaryCareer['desc'] }}</p>

        <div class="split-bars">
          <div class="mini-bar-card">
            <div class="mini-bar-top"><span>Skill Match (50%)</span><strong>{{ $primaryCareer['skill'] }}%</strong></div>
            <div class="bar-bg"><div class="bar-val" style="width:{{ $primaryCareer['skill'] }}%"></div></div>
          </div>
          <div class="mini-bar-card">
            <div class="mini-bar-top"><span>Career Interest (50%)</span><strong>{{ $primaryCareer['interest'] }}%</strong></div>
            <div class="bar-bg"><div class="bar-val coral" style="width:{{ $primaryCareer['interest'] }}%"></div></div>
          </div>
        </div>

        <button type="button" class="btn btn-coral-soft" onclick="jumpToSkills({{ $primaryCareer['id'] }})">
          See skills employers ask for →
        </button>
      </div>

      <div class="ring-wrap">
        <div class="fit-ring" style="--pct: {{ $primaryCareer['fit'] }}">
          <div class="fit-ring-inner">
            <strong>{{ $primaryCareer['fit'] }}%</strong>
            <span>Overall Fit</span>
          </div>
        </div>
      </div>
    </article>
  @endif

  <div class="two-zone">
    <div>
      <h2 class="zone-title">Two Alternative Recommendations</h2>
      <div class="alt-stack">
        @foreach ($alternativeCareers as $alt)
          <article class="alt-tile">
            <div class="rank-orb">#{{ $alt['rank'] }}</div>
            <div>
              <h3>{{ $alt['name'] }}</h3>
              <div class="alt-branch">{{ $alt['branch'] }} · Skill {{ $alt['skill'] }}% · Interest {{ $alt['interest'] }}%</div>
              <p class="alt-desc">{{ $alt['desc'] }}</p>
              <div class="mini-chips">
                @foreach ($alt['skills']->take(4) as $s)
                  <span class="mini-chip">{{ $s['name'] }}</span>
                @endforeach
              </div>
            </div>
            <div class="alt-score-badge">
              <strong>{{ $alt['fit'] }}%</strong>
              <span>Overall fit</span>
            </div>
          </article>
        @endforeach
      </div>
    </div>

    {{-- Grouped Bar Chart: Last 6 Months vs Last 7 Days --}}
    <aside class="chart-card">
      <div class="kicker" style="margin-bottom:3px;">Market Context Chart</div>
      <h3>Job-Posting Activity</h3>
      <p class="chart-sub">Collected postings for your top 3 matches (separate from your match score).</p>

      <div class="chart-legend">
        <span class="legend-item"><i class="legend-dot m6"></i> Last 6 Months</span>
        <span class="legend-item"><i class="legend-dot d7"></i> Last 7 Days</span>
      </div>

      @php $max6m = max($topThreePayload->max('p6m'), 1); @endphp
      @foreach ($topThreePayload as $item)
        @php
          $w6m = round(($item['p6m'] / $max6m) * 100);
          $w7d = $item['p7d'] > 0 ? max(6, round(($item['p7d'] / $max6m) * 100)) : 0;
        @endphp
        <div class="chart-group">
          <div class="chart-role-head">
            <div>{{ $item['name'] }}</div>
            <span>#{{ $item['rank'] }} Match</span>
          </div>
          <div class="chart-bar-row">
            <small>6 Months</small>
            <div class="chart-track"><div class="chart-fill-6m" style="width:{{ $w6m }}%"></div></div>
            <b>{{ $item['p6m'] }}</b>
          </div>
          <div class="chart-bar-row">
            <small>7 Days</small>
            <div class="chart-track"><div class="chart-fill-7d" style="width:{{ $w7d }}%"></div></div>
            <b style="color:var(--coral);">{{ $item['p7d'] }}</b>
          </div>
        </div>
      @endforeach
    </aside>
  </div>
</section>