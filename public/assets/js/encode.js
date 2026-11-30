// Teacher grade encoding (FR-06): load roster, validate, save drafts, submit quarter.
import { api, qs } from './lib/api.js';
import { confirmDialog, esc, stateHtml, toast } from './lib/ui.js';

const root = document.querySelector('[data-encoder]');
if (root) init(root);

const STATUS = {
  draft: ['badge-draft', 'Draft'],
  submitted: ['badge-submitted', 'Submitted — awaiting verification'],
  returned: ['badge-returned', 'Returned for correction'],
  locked: ['badge-locked', 'Published (locked)'],
};

function init(root) {
  const mappingId = Number(root.dataset.mappingId);
  const quarter = Number(root.dataset.quarter);
  const body = root.querySelector('[data-enc-body]');
  const form = root.querySelector('[data-enc-form]');
  const actions = root.querySelector('[data-enc-actions]');
  const statusEl = root.querySelector('[data-enc-status]');
  const alertEl = root.querySelector('[data-enc-alert]');
  const progress = root.querySelector('[data-enc-progress]');
  const saveBtn = root.querySelector('[data-enc-save]');
  const submitBtn = root.querySelector('[data-enc-submit]');
  let state = null;
  let dirty = false;

  async function load() {
    body.innerHTML = stateHtml('loading', 'Loading roster…');
    try {
      state = await api(`/api/teacher/grades${qs({ mapping_id: mappingId, quarter })}`);
      render();
    } catch (e) {
      body.innerHTML = stateHtml('error', 'Could not load the roster', e.message);
      actions.hidden = true;
    }
  }

  function render() {
    const [cls, label] = STATUS[state.status] ?? STATUS.draft;
    statusEl.innerHTML = `<span class="badge ${cls}">${esc(label)}</span>`;
    alertEl.innerHTML = '';
    if (state.status === 'returned' && state.reason) {
      alertEl.innerHTML = `<div class="alert alert-warning" role="status"><strong>Adviser note:</strong> ${esc(state.reason)}</div>`;
    } else if (state.status === 'locked') {
      alertEl.innerHTML = '<div class="alert alert-info" role="status">This quarter is published to learners and locked. Ask your class adviser to reopen it if a correction is needed.</div>';
    } else if (state.status === 'submitted') {
      alertEl.innerHTML = '<div class="alert alert-info" role="status">Submitted for verification. Ratings are read-only until the adviser approves or returns them.</div>';
    }
    if (!state.learners.length) {
      body.innerHTML = stateHtml('empty', 'No learners enrolled', 'The adviser has not enrolled learners in this section yet.');
      actions.hidden = true;
      return;
    }
    const ro = !state.editable;
    body.innerHTML = `
      <table class="table">
        <caption class="sr-only">Quarter ${quarter} ratings</caption>
        <thead><tr><th scope="col" class="col-idx">#</th><th scope="col">Learner</th><th scope="col" class="num col-rating">Q${quarter} rating</th></tr></thead>
        <tbody>${state.learners.map((l, i) => `
          <tr>
            <td class="col-idx">${i + 1}</td>
            <td><label for="r-${l.learner_id}">${esc(l.name)}</label></td>
            <td class="num">${ro
              ? `<span class="${l.rating === null ? 'missing' : ''}">${l.rating ?? '—'}</span>`
              : `<input id="r-${l.learner_id}" type="number" inputmode="numeric" min="0" max="100" step="1"
                   data-learner="${l.learner_id}" value="${l.rating ?? ''}" aria-describedby="e-${l.learner_id}">
                 <span class="field-error" id="e-${l.learner_id}" hidden></span>`}</td>
          </tr>`).join('')}
        </tbody>
      </table>`;
    actions.hidden = ro;
    dirty = false;
    updateProgress();
  }

  function inputs() { return [...body.querySelectorAll('input[data-learner]')]; }

  function validateInput(inp) {
    const err = body.querySelector(`#e-${inp.dataset.learner}`);
    const v = inp.value.trim();
    let msg = '';
    if (v !== '' && (!/^\d{1,3}$/.test(v) || Number(v) > 100)) msg = '0–100 only';
    inp.toggleAttribute('aria-invalid', !!msg);
    if (msg) inp.setAttribute('aria-invalid', 'true'); else inp.removeAttribute('aria-invalid');
    if (err) { err.textContent = msg; err.hidden = !msg; }
    return !msg;
  }

  function updateProgress() {
    const all = inputs();
    const filled = all.filter((i) => i.value.trim() !== '').length;
    progress.textContent = all.length ? `${filled} of ${all.length} learners rated${dirty ? ' · unsaved changes' : ''}` : '';
  }

  body.addEventListener('input', (e) => {
    if (e.target.matches('input[data-learner]')) { dirty = true; validateInput(e.target); updateProgress(); }
  });

  async function save() {
    const all = inputs();
    const ok = all.map(validateInput).every(Boolean);
    if (!ok) {
      toast('Fix the highlighted ratings before saving.', 'error');
      all.find((i) => i.getAttribute('aria-invalid') === 'true')?.focus();
      return false;
    }
    const grades = all.map((i) => ({ learner_id: Number(i.dataset.learner), rating: i.value.trim() === '' ? null : Number(i.value) }));
    saveBtn.disabled = true; submitBtn.disabled = true;
    try {
      const res = await api('/api/teacher/grades', { method: 'PUT', body: { mapping_id: mappingId, quarter, grades } });
      dirty = false;
      updateProgress();
      toast(res.changed ? `Saved ${res.changed} change(s).` : 'No changes to save.', 'success');
      return true;
    } catch (e) {
      if (e.status === 409) await load();
      if (e.fields) {
        for (const [k, msg] of Object.entries(e.fields)) {
          const id = k.split('.')[1];
          const inp = body.querySelector(`input[data-learner="${CSS.escape(id)}"]`);
          if (inp) { inp.setAttribute('aria-invalid', 'true'); const er = body.querySelector(`#e-${id}`); if (er) { er.textContent = msg; er.hidden = false; } }
        }
      }
      toast(e.message, 'error');
      return false;
    } finally {
      saveBtn.disabled = false; submitBtn.disabled = false;
    }
  }

  form.addEventListener('submit', (e) => { e.preventDefault(); save(); });

  submitBtn.addEventListener('click', async () => {
    const blanks = inputs().filter((i) => i.value.trim() === '').length;
    if (blanks) { toast(`${blanks} learner(s) still have no rating.`, 'error'); return; }
    const ok = await confirmDialog({
      title: 'Submit quarter for verification?',
      message: `Q${quarter} ratings will be sent to the class adviser and become read-only until approved or returned.`,
      confirmLabel: 'Submit quarter',
    });
    if (!ok) return;
    if (dirty && !(await save())) return;
    submitBtn.disabled = true;
    try {
      await api('/api/teacher/grade-submissions', { method: 'POST', body: { mapping_id: mappingId, quarter } });
      toast('Quarter submitted for verification.', 'success');
      await load();
    } catch (e) {
      toast(e.message, 'error');
    } finally {
      submitBtn.disabled = false;
    }
  });

  window.addEventListener('beforeunload', (e) => { if (dirty) { e.preventDefault(); e.returnValue = ''; } });
  load();
}
