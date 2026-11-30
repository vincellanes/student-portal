<header class="page-head">
  <div class="page-title">
    <h1>What-If Honors Calculator</h1>
    <p class="lead">Type the scores you are aiming for in the empty boxes. Your projected GWA and honors update instantly.</p>
  </div>
</header>

<div data-calculator>
  <div class="calc-grid">
    <section class="card card-flush">
      <div class="card-head">
        <h2>Your ratings</h2>
        <div class="field">
          <label for="c-year">School year</label>
          <select id="c-year" data-calc-year></select>
        </div>
      </div>
      <div class="toolbar card-toolbar">
        <div class="quick-fill">
          <label for="c-fill">Quick fill all empty boxes with</label>
          <input id="c-fill" type="number" min="0" max="100" step="1" value="90" inputmode="numeric" data-calc-fill>
          <input type="range" min="60" max="100" step="1" value="90" aria-label="Fill value slider" data-calc-fill-range>
          <button type="button" class="btn btn-accent btn-sm" data-calc-fill-btn>Fill blanks</button>
          <button type="button" class="btn btn-ghost btn-sm" data-calc-reset>Reset targets</button>
        </div>
        <div class="legend" aria-hidden="true">
          <span><span class="swatch"></span>Published (read-only)</span>
          <span><span class="swatch target"></span>Your target (editable)</span>
        </div>
      </div>
      <div class="table-wrap" data-calc-body></div>
      <p class="estimate-note card-foot" role="note"><strong>Estimate only.</strong> This is not official honors eligibility. Your target scores are never saved.</p>
    </section>

    <aside class="stack calc-aside" aria-label="Projection results">
      <section class="card" data-calc-result></section>
      <section class="card">
        <h2>DepEd honors tiers</h2>
        <ul class="tier-list" data-calc-tiers></ul>
        <details class="how-details"><summary>How is this calculated?</summary><p class="estimate-note mt-0">Projected final = round((Q1 + Q2 + Q3 + Q4) ÷ 4). Projected GWA = average of all subject finals (equal weight), rounded half-up. These are proposed assumptions pending school confirmation.</p></details>
      </section>
    </aside>
  </div>
  <p class="sr-only" aria-live="polite" data-calc-live></p>
</div>
