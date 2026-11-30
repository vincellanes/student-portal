// Learner reviewer library (FR-04) with AJAX completion tracking (FR-05).
import { api, qs, u } from './lib/api.js';
import { esc, fmtDate, fmtSize, iconSvg, stateHtml, toast } from './lib/ui.js';

const root = document.querySelector('[data-library]');
if (root) init(root);

function init(root) {
  const form = root.querySelector('[data-lib-filters]');
  const body = root.querySelector('[data-lib-body]');
  const countEl = root.querySelector('[data-lib-count]');
  const bar = root.querySelector('[data-lib-progress]');
  const live = root.querySelector('[data-lib-live]');
  let controller = null;
  let debounce = null;

  function setCounts(c) {
    countEl.textContent = `${c.completed} of ${c.total} completed`;
    bar.max = Math.max(1, c.total);
    bar.value = c.completed;
    bar.textContent = `${c.completed} of ${c.total}`;
  }

  function params() {
    const fd = new FormData(form);
    return Object.fromEntries([...fd.entries()].filter(([, v]) => v !== '' && v !== 'all'));
  }

  async function load() {
    controller?.abort();
    controller = new AbortController();
    body.innerHTML = stateHtml('loading', 'Loading reviewers…');
    try {
      const d = await api(`/api/reviewers${qs(params())}`, { signal: controller.signal });
      setCounts(d.counts);
      render(d.items);
      live.textContent = `${d.items.length} reviewer${d.items.length === 1 ? '' : 's'} shown.`;
    } catch (e) {
      if (e.name === 'AbortError') return;
      body.innerHTML = `${stateHtml('error', 'Could not load reviewers', e.message)}<p class="state"><button type="button" class="btn btn-ghost" data-retry>Try again</button></p>`;
      body.querySelector('[data-retry]').addEventListener('click', load);
    }
  }

  function render(items) {
    if (!items.length) {
      const filtered = Object.keys(params()).length > 0;
      body.innerHTML = stateHtml('empty', filtered ? 'No reviewers match your filters' : 'No reviewers yet',
        filtered ? 'Try clearing the filters.' : 'Your teachers have not uploaded reviewers for your subjects.');
      return;
    }
    body.innerHTML = `<ul class="rev-list">${items.map((r) => `
      <li class="rev-card${r.is_completed ? ' is-done' : ''}" data-rev="${r.rev_id}">
        <h3>${esc(r.title)}</h3>
        <p class="rev-meta mb-0">
          <span class="badge badge-q">Q${r.quarter}</span>
          <span>${esc(r.subject_name)}</span>
        </p>
        <p class="rev-meta mb-0"><span>Uploaded ${esc(fmtDate(r.created_at))}</span><span aria-hidden="true">·</span><span>PDF, ${esc(fmtSize(r.file_size))}</span></p>
        <div class="rev-actions">
          <a class="btn btn-accent btn-sm" href="${esc(u(r.download_url))}" download>
            ${iconSvg('download')}
            Download<span class="sr-only"> ${esc(r.title)}</span></a>
          <label class="rev-check">
            <input type="checkbox" data-progress="${r.rev_id}"${r.is_completed ? ' checked' : ''}>
            <span data-check-label>${r.is_completed ? 'Completed' : 'Mark completed'}</span><span class="sr-only"> — ${esc(r.title)}</span>
          </label>
        </div>
      </li>`).join('')}</ul>`;
  }

  // Completion checkbox: disable while pending, revert + retry feedback on failure.
  body.addEventListener('change', async (e) => {
    const box = e.target.closest('input[data-progress]');
    if (!box) return;
    const desired = box.checked;
    const label = box.closest('.rev-check');
    const card = box.closest('.rev-card');
    box.disabled = true;
    label.setAttribute('aria-busy', 'true');
    try {
      const d = await api(`/api/me/reviewer-progress/${encodeURIComponent(box.dataset.progress)}`, { method: 'PUT', body: { is_completed: desired } });
      box.checked = d.is_completed;
      card.classList.toggle('is-done', d.is_completed);
      label.querySelector('[data-check-label]').textContent = d.is_completed ? 'Completed' : 'Mark completed';
      setCounts(d.counts);
      live.textContent = d.is_completed ? 'Marked as completed.' : 'Marked as not completed.';
      if (form.completion.value !== 'all') setTimeout(load, 400);
    } catch (err) {
      box.checked = !desired;   // restore prior state
      toast(`${err.message || 'Could not save your progress.'} Please try again.`, 'error');
      live.textContent = 'Saving failed. Your previous selection was restored.';
    } finally {
      box.disabled = false;
      label.removeAttribute('aria-busy');
    }
  });

  form.addEventListener('input', (e) => {
    clearTimeout(debounce);
    debounce = setTimeout(load, e.target.type === 'search' ? 300 : 0);
  });
  form.addEventListener('submit', (e) => { e.preventDefault(); load(); });
  form.addEventListener('reset', () => setTimeout(load, 0));
  load();
}
