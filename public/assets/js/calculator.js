// What-If Honors Calculator (FR-03). Reads published grades; targets live only in the page.
// Nothing here writes to the server: hypothetical scores are never persisted.
import { api, qs } from './lib/api.js';
import { esc, iconSvg, stateHtml } from './lib/ui.js';
import { TIERS, parseRating, project } from './lib/honors.js';

const root = document.querySelector('[data-calculator]');
if (root) init(root);

function init(root) {
  const body = root.querySelector('[data-calc-body]');
  const yearSel = root.querySelector('[data-calc-year]');
  const resultEl = root.querySelector('[data-calc-result]');
  const tierList = root.querySelector('[data-calc-tiers]');
  const fillInput = root.querySelector('[data-calc-fill]');
  const fillRange = root.querySelector('[data-calc-fill-range]');
  const fillBtn = root.querySelector('[data-calc-fill-btn]');
  const resetBtn = root.querySelector('[data-calc-reset]');
  const live = root.querySelector('[data-calc-live]');
  let subjects = [];

  tierList.innerHTML = TIERS.map((t) => `
    <li class="tier" data-tier="${t.key}">
      <span><strong>${esc(t.label)}</strong><br><span class="tier-range">GWA ${t.min}–${t.max}</span></span>
      <span class="tier-flag">${iconSvg('star')}Projected</span>
    </li>`).join('') + `
    <li class="tier" data-tier="none"><span><strong>No projected honors tier</strong><br><span class="tier-range">GWA below 90</span></span><span class="tier-flag">${iconSvg('star')}Projected</span></li>`;

  async function load(syId) {
    body.innerHTML = stateHtml('loading', 'Loading your published grades…');
    resultEl.innerHTML = '';
    try {
      const d = await api(`/api/me/grades${qs({ sy_id: syId })}`);
      if (yearSel && !yearSel.options.length) {
        yearSel.innerHTML = d.years.map((y) => `<option value="${y.sy_id}">${esc(y.label)}${y.is_active ? ' (current)' : ''}</option>`).join('');
      }
      if (yearSel && d.school_year) yearSel.value = String(d.school_year.sy_id);
      if (!d.subjects.length) {
        body.innerHTML = stateHtml('empty', 'No learning areas yet', 'You are not enrolled in a section with subjects for this school year.');
        subjects = [];
        recalc();
        return;
      }
      subjects = d.subjects.map((s) => ({
        name: s.subject_name,
        published: [s.q1, s.q2, s.q3, s.q4],
        targets: [null, null, null, null],
      }));
      render();
      recalc();
    } catch (e) {
      body.innerHTML = stateHtml('error', 'Could not load your grades', e.message);
    }
  }

  function render() {
    body.innerHTML = `
      <table class="table table-cards">
        <caption class="sr-only">Published ratings and target ratings by learning area</caption>
        <thead><tr><th scope="col">Learning area</th>${[1, 2, 3, 4].map((q) => `<th scope="col" class="num">Q${q}</th>`).join('')}<th scope="col" class="num">Projected final</th></tr></thead>
        <tbody>${subjects.map((s, i) => `
          <tr>
            <th scope="row">${esc(s.name)}</th>
            ${s.published.map((v, q) => (v !== null
              ? `<td class="num" data-label="Q${q + 1}"><span class="published-val" aria-label="Q${q + 1} published ${v}">${v}</span></td>`
              : `<td class="num" data-label="Q${q + 1}"><label class="sr-only" for="t-${i}-${q}">${esc(s.name)} Q${q + 1} target</label>
                   <input id="t-${i}-${q}" class="target-input" type="number" inputmode="numeric" min="0" max="100" step="1"
                     data-s="${i}" data-q="${q}" placeholder="?"></td>`)).join('')}
            <td class="num final" data-final="${i}" data-label="Projected final">—</td>
          </tr>`).join('')}
        </tbody>
      </table>`;
  }

  function recalc() {
    const p = project(subjects);
    p.rows.forEach((r, i) => {
      const cell = body.querySelector(`[data-final="${i}"]`);
      if (cell) {
        cell.textContent = r.final ?? '—';
        cell.title = r.final === null ? `${r.missing} quarter(s) still need a target` : '';
      }
    });
    root.querySelectorAll('.tier').forEach((li) => {
      const on = p.tier && li.dataset.tier === p.tier.key;
      li.classList.toggle('is-current', !!on);
      if (on) li.setAttribute('aria-current', 'true'); else li.removeAttribute('aria-current');
    });
    if (!subjects.length) {
      resultEl.innerHTML = '';
      return;
    }
    if (!p.complete) {
      resultEl.innerHTML = `
        <div class="gwa-box" role="status">
          <p>Projected GWA</p>
          <p class="gwa-value" aria-hidden="true">—</p>
          <p class="gwa-tier">Incomplete projection</p>
          <p class="gwa-note">Fill in every empty box to see your GWA. ${p.incompleteCount} subject${p.incompleteCount === 1 ? '' : 's'} still need${p.incompleteCount === 1 ? 's' : ''} targets.</p>
        </div>`;
      live.textContent = `Projection incomplete: ${p.incompleteCount} learning areas still need targets.`;
      return;
    }
    resultEl.innerHTML = `
      <div class="gwa-box" role="status">
        <p>Projected GWA (estimate)</p>
        <p class="gwa-value">${p.gwa}</p>
        <p class="gwa-tier">${p.tier.key === 'none' ? 'No projected honors tier' : `${iconSvg('star')} ${esc(p.tier.label)}`}</p>
      </div>`;
    live.textContent = `Projected GWA ${p.gwa}: ${p.tier.label}.`;
  }

  body.addEventListener('input', (e) => {
    const inp = e.target.closest('input[data-s]');
    if (!inp) return;
    const v = inp.value.trim();
    const parsed = parseRating(v);
    const invalid = v !== '' && parsed === null;
    if (invalid) inp.setAttribute('aria-invalid', 'true'); else inp.removeAttribute('aria-invalid');
    subjects[Number(inp.dataset.s)].targets[Number(inp.dataset.q)] = parsed;
    recalc();
  });

  // Bulk fill: slider + number kept in sync
  fillRange?.addEventListener('input', () => { fillInput.value = fillRange.value; });
  fillInput?.addEventListener('input', () => { const v = parseRating(fillInput.value); if (v !== null) fillRange.value = String(v); });
  fillBtn?.addEventListener('click', () => {
    const v = parseRating(fillInput.value);
    if (v === null) { fillInput.setAttribute('aria-invalid', 'true'); fillInput.focus(); return; }
    fillInput.removeAttribute('aria-invalid');
    body.querySelectorAll('input[data-s]').forEach((inp) => {
      if (inp.value.trim() === '') {
        inp.value = String(v);
        subjects[Number(inp.dataset.s)].targets[Number(inp.dataset.q)] = v;
        inp.removeAttribute('aria-invalid');
      }
    });
    recalc();
  });

  resetBtn?.addEventListener('click', () => {
    subjects.forEach((s) => { s.targets = [null, null, null, null]; });
    body.querySelectorAll('input[data-s]').forEach((inp) => { inp.value = ''; inp.removeAttribute('aria-invalid'); });
    recalc();
    live.textContent = 'All targets cleared.';
  });

  yearSel?.addEventListener('change', () => load(yearSel.value));
  load(null);
}
