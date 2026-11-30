// Adviser/admin interactions: grade verification dialog, temporary-password dialogs, account form.
import { api } from './lib/api.js';
import { confirmDialog, esc, stateHtml, toast } from './lib/ui.js';

// ------------------------------------------------------------ Grade verification
const reviewDlg = document.querySelector('[data-review-dialog]');
if (reviewDlg) {
  const $ = (s) => reviewDlg.querySelector(s);
  let opener = null;
  const close = () => { reviewDlg.close(); opener?.focus(); };
  reviewDlg.addEventListener('cancel', (e) => { e.preventDefault(); close(); });

  document.addEventListener('click', async (e) => {
    const btn = e.target.closest('[data-review-lock]');
    if (!btn) return;
    opener = btn;
    const id = btn.dataset.reviewLock;
    $('[data-review-body]').innerHTML = stateHtml('loading', 'Loading ratings…');
    $('[data-review-meta]').innerHTML = '';
    $('[data-review-actions]').innerHTML = '<button type="button" class="btn btn-ghost" data-close>Close</button>';
    $('[data-close]').addEventListener('click', close);
    reviewDlg.showModal();
    try {
      const d = await api(`/api/admin/grade-locks/${encodeURIComponent(id)}`);
      renderReview(d);
    } catch (err) {
      $('[data-review-body]').innerHTML = stateHtml('error', 'Could not load submission', err.message);
    }
  });

  function renderReview(d) {
    $('[data-review-title]').textContent = `${d.mapping.subject} · Q${d.quarter}`;
    const statusLabel = { draft: 'Draft', submitted: 'Submitted', returned: 'Returned', locked: 'Published' }[d.status];
    $('[data-review-meta]').innerHTML = `
      <p class="mb-0"><strong>${esc(d.mapping.section)}</strong> · S.Y. ${esc(d.mapping.school_year)} ·
      <span class="badge badge-${esc(d.status)}">${esc(statusLabel)}</span></p>
      ${d.reason ? `<p class="hint">${esc(d.reason)}</p>` : ''}`;
    const rated = d.learners.filter((l) => l.rating !== null).length;
    $('[data-review-body]').innerHTML = d.learners.length ? `
      <table class="table"><caption>${rated} of ${d.learners.length} learners rated</caption>
        <thead><tr><th scope="col">#</th><th scope="col">Learner</th><th scope="col" class="num">Q${d.quarter}</th></tr></thead>
        <tbody>${d.learners.map((l, i) => `<tr><td>${i + 1}</td><td>${esc(l.name)}</td>
          <td class="num ${l.rating === null ? 'missing' : ''}">${l.rating ?? '—'}</td></tr>`).join('')}</tbody>
      </table>` : stateHtml('empty', 'No learners enrolled');

    const acts = $('[data-review-actions]');
    acts.innerHTML = '<button type="button" class="btn btn-ghost" data-close>Close</button>';
    if (d.status === 'submitted') {
      acts.insertAdjacentHTML('beforeend', `
        <button type="button" class="btn btn-danger" data-decide="return">Return to teacher</button>
        <button type="button" class="btn btn-primary" data-decide="approve">Approve &amp; publish</button>`);
    } else if (d.status === 'locked') {
      acts.insertAdjacentHTML('beforeend', '<button type="button" class="btn btn-danger" data-decide="reopen">Reopen for correction</button>');
    }
    acts.querySelector('[data-close]').addEventListener('click', close);
    acts.querySelectorAll('[data-decide]').forEach((b) => b.addEventListener('click', () => decide(d, b.dataset.decide)));
  }

  async function decide(d, action) {
    const cfg = {
      approve: { title: 'Approve and publish?', message: `Q${d.quarter} ${d.mapping.subject} ratings for ${d.mapping.section} will be locked and become visible to learners.`, confirmLabel: 'Approve & publish' },
      return: { title: 'Return to teacher?', message: 'The teacher will be able to edit and resubmit. Explain what needs correction.', confirmLabel: 'Return', danger: true, requireReason: true },
      reopen: { title: 'Reopen published quarter?', message: 'The quarter will be hidden from learners until it is corrected, resubmitted and approved again. This is recorded in the audit log.', confirmLabel: 'Reopen', danger: true, requireReason: true },
    }[action];
    reviewDlg.close();
    const ok = await confirmDialog(cfg);
    if (!ok) { reviewDlg.showModal(); return; }
    try {
      await api(`/api/admin/grade-locks/${d.lock_id}/decision`, { method: 'POST', body: { action, reason: ok.reason || undefined } });
      try { sessionStorage.setItem('dtech:flash', { approve: 'Quarter approved and published.', return: 'Submission returned to the teacher.', reopen: 'Quarter reopened for correction.' }[action]); } catch { /* ignore */ }
      window.location.reload();
    } catch (err) {
      toast(err.message, 'error');
    }
  }
}

// ------------------------------------------------------------ Temporary password dialog
const tempDlg = document.querySelector('[data-temp-dialog]');
function showTemp(password, name, reloadAfter) {
  if (!tempDlg) { toast(`Temporary password: ${password}`, 'info', 20000); return; }
  tempDlg.querySelector('[data-temp-value]').textContent = password;
  tempDlg.querySelector('[data-temp-text]').textContent =
    `Share this one-time password privately with ${name}. It will not be shown again. They must change it at first sign-in.`;
  const done = () => { tempDlg.close(); if (reloadAfter) window.location.reload(); };
  tempDlg.querySelector('[data-temp-close]').onclick = done;
  tempDlg.oncancel = (e) => { e.preventDefault(); done(); };
  tempDlg.querySelector('[data-temp-copy]').onclick = async () => {
    try { await navigator.clipboard.writeText(password); toast('Copied to clipboard.', 'success'); } catch { toast('Copy failed; select the text instead.', 'error'); }
  };
  tempDlg.showModal();
}

document.addEventListener('click', async (e) => {
  const btn = e.target.closest('[data-reset-password]');
  if (!btn) return;
  const name = btn.dataset.name;
  const ok = await confirmDialog({
    title: 'Reset password?',
    message: `Generate a new temporary password for ${name}? Their current password stops working immediately.`,
    confirmLabel: 'Reset password', danger: true,
  });
  if (!ok) return;
  btn.disabled = true;
  try {
    const d = await api(`/api/admin/users/${encodeURIComponent(btn.dataset.resetPassword)}/reset-password`, { method: 'POST', body: {} });
    showTemp(d.temporary_password, name, false);
  } catch (err) {
    toast(err.message, 'error');
  } finally {
    btn.disabled = false;
  }
});

// Account creation: show learner/staff fields by role; show temp password on success.
const accForm = document.querySelector('[data-account-form]');
if (accForm) {
  const roleSel = accForm.querySelector('[data-role-select]');
  const sync = () => {
    const learner = roleSel.value === 'learner';
    accForm.querySelectorAll('[data-learner-only]').forEach((el) => { el.hidden = !learner; el.querySelectorAll('input,select').forEach((i) => { i.disabled = !learner; }); });
    accForm.querySelectorAll('[data-staff-only]').forEach((el) => { el.hidden = learner; el.querySelectorAll('input,select').forEach((i) => { i.disabled = learner; }); });
  };
  roleSel.addEventListener('change', sync);
  sync();
  accForm.addEventListener('api:success', (e) => {
    const u = e.detail.user;
    showTemp(e.detail.temporary_password, `${u.first_name} ${u.last_name}`, true);
  });
}
