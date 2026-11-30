// Learner grade viewer (FR-02): published ratings only; missing shown as em dash, never zero.
import { api, qs } from './lib/api.js';
import { esc, fmtRating, stateHtml } from './lib/ui.js';

const root = document.querySelector('[data-grade-viewer]');
if (root) init(root);

function init(root) {
  const yearSel = root.querySelector('[data-year]');
  const body = root.querySelector('[data-grades-body]');
  const meta = root.querySelector('[data-grades-meta]');

  async function load(syId) {
    body.innerHTML = stateHtml('loading', 'Loading your grades…');
    try {
      const d = await api(`/api/me/grades${qs({ sy_id: syId })}`);
      if (!d.school_year) {
        yearSel.disabled = true;
        meta.textContent = '';
        body.innerHTML = stateHtml('empty', 'No enrollment found', 'You are not enrolled in a section yet. Please contact your class adviser.');
        return;
      }
      yearSel.innerHTML = d.years.map((y) => `<option value="${y.sy_id}"${y.sy_id === d.school_year.sy_id ? ' selected' : ''}>${esc(y.label)}${y.is_active ? ' (current)' : ''}</option>`).join('');
      meta.textContent = `Grade ${d.enrollment.grade_level} – ${d.enrollment.section} · ${d.summary.published_quarters} of ${d.summary.total_quarters} quarterly ratings published`;
      if (!d.subjects.length) {
        body.innerHTML = stateHtml('empty', 'No learning areas yet', 'Subjects for your section have not been set up.');
        return;
      }
      // data-label feeds the phone layout, where each learning area becomes a card with a label above every rating.
      const cell = (v, label) => `<td class="num${v === null ? ' missing' : ''}" data-label="${label}">${v === null ? '<span aria-hidden="true">—</span><span class="sr-only">Not yet published</span>' : v}</td>`;
      body.innerHTML = `
        <table class="table table-cards">
          <caption>School year ${esc(d.school_year.label)} · published ratings</caption>
          <thead><tr><th scope="col">Learning area</th><th scope="col" class="num">Q1</th><th scope="col" class="num">Q2</th><th scope="col" class="num">Q3</th><th scope="col" class="num">Q4</th><th scope="col" class="num">Final rating</th></tr></thead>
          <tbody>${d.subjects.map((s) => `
            <tr><th scope="row">${esc(s.subject_name)}</th>${cell(s.q1, 'Q1')}${cell(s.q2, 'Q2')}${cell(s.q3, 'Q3')}${cell(s.q4, 'Q4')}
              <td class="num final${s.final_rating === null ? ' missing' : ''}" data-label="Final rating">${fmtRating(s.final_rating)}</td></tr>`).join('')}
          </tbody>
          <tfoot><tr><td colspan="5">General average</td>
            <td class="num${d.summary.gwa === null ? ' missing' : ''}">${fmtRating(d.summary.gwa)}</td></tr></tfoot>
        </table>`;
    } catch (e) {
      body.innerHTML = `${stateHtml('error', 'Could not load your grades', e.message)}<p class="state"><button type="button" class="btn btn-ghost" data-retry>Try again</button></p>`;
      body.querySelector('[data-retry]')?.addEventListener('click', () => load(yearSel.value || null));
    }
  }

  yearSel.addEventListener('change', () => load(yearSel.value));
  load(null);
}
