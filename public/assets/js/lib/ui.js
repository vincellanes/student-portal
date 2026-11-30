// Small UI helpers: toasts, accessible confirm dialog, escaping, formatting.

export function toast(message, type = 'info', ms = 4500) {
  const region = document.querySelector('[data-toasts]');
  if (!region) return;
  const el = document.createElement('div');
  el.className = `toast toast-${type}`;
  el.setAttribute('role', type === 'error' ? 'alert' : 'status');
  el.textContent = message;
  region.append(el);
  setTimeout(() => el.remove(), ms);
}

/**
 * Promise-based confirmation using the shared <dialog>.
 * @returns {Promise<false|{reason:string}>}
 */
export function confirmDialog({ title = 'Please confirm', message = '', confirmLabel = 'Confirm', danger = false, requireReason = false } = {}) {
  const dlg = document.querySelector('[data-confirm-dialog]');
  if (!dlg || typeof dlg.showModal !== 'function') {
    return Promise.resolve(window.confirm(message) ? { reason: '' } : false);
  }
  const $ = (s) => dlg.querySelector(s);
  $('[data-confirm-title]').textContent = title;
  $('[data-confirm-message]').textContent = message;
  const ok = $('[data-confirm-ok]');
  ok.textContent = confirmLabel;
  ok.className = `btn ${danger ? 'btn-danger' : 'btn-primary'}`;
  const wrap = $('[data-confirm-reason-wrap]');
  const reason = $('[data-confirm-reason]');
  const reasonErr = $('[data-confirm-reason-error]');
  wrap.hidden = !requireReason;
  reason.value = '';
  reasonErr.hidden = true;
  reason.removeAttribute('aria-invalid');
  const opener = document.activeElement;

  return new Promise((resolve) => {
    const cleanup = (result) => {
      ok.removeEventListener('click', onOk);
      $('[data-confirm-cancel]').removeEventListener('click', onCancel);
      dlg.removeEventListener('cancel', onCancel);
      if (dlg.open) dlg.close();
      opener?.focus?.();
      resolve(result);
    };
    const onOk = () => {
      if (requireReason && reason.value.trim().length < 3) {
        reasonErr.hidden = false;
        reason.setAttribute('aria-invalid', 'true');
        reason.focus();
        return;
      }
      cleanup({ reason: reason.value.trim() });
    };
    const onCancel = (e) => { e?.preventDefault?.(); cleanup(false); };
    ok.addEventListener('click', onOk);
    $('[data-confirm-cancel]').addEventListener('click', onCancel);
    dlg.addEventListener('cancel', onCancel);
    dlg.showModal();
    (requireReason ? reason : $('[data-confirm-cancel]')).focus();
  });
}

const ICON_PATHS = {
  check: '<path d="M5 12l5 5L20 7"/>',
  star: '<path d="M12 3l2.7 5.6 6.1.9-4.4 4.3 1 6.1L12 17l-5.4 2.9 1-6.1L3.2 9.5l6.1-.9z"/>',
  download: '<path d="M12 4v12M7 11l5 5 5-5"/><path d="M4 20h16"/>',
};
/** Inline SVG icon, matching icon() in app/helpers.php. */
export function iconSvg(name) {
  return `<svg class="icon" aria-hidden="true" focusable="false" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">${ICON_PATHS[name] ?? ''}</svg>`;
}

export function esc(s) {
  return String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
}

export const DASH = '—';
export const fmtRating = (v) => (v === null || v === undefined ? DASH : String(v));

export function fmtSize(bytes) {
  if (bytes >= 1048576) return `${(bytes / 1048576).toFixed(1)} MB`;
  if (bytes >= 1024) return `${Math.round(bytes / 1024)} KB`;
  return `${bytes} B`;
}

export function fmtDate(iso) {
  if (!iso) return DASH;
  return new Intl.DateTimeFormat('en-PH', { timeZone: 'Asia/Manila', year: 'numeric', month: 'short', day: 'numeric' }).format(new Date(iso));
}

export function stateHtml(kind, title, text = '') {
  const spinner = kind === 'loading' ? '<div class="spinner" aria-hidden="true"></div>' : '';
  return `<div class="state" role="${kind === 'error' ? 'alert' : 'status'}">${spinner}<strong>${esc(title)}</strong>${text ? `<span>${esc(text)}</span>` : ''}</div>`;
}

/** Show field errors returned by the API next to inputs inside a form. */
export function showFieldErrors(form, fields = {}) {
  form.querySelectorAll('[data-field-error]').forEach((el) => el.remove());
  form.querySelectorAll('[aria-invalid="true"]').forEach((el) => el.removeAttribute('aria-invalid'));
  let first = null;
  for (const [name, msg] of Object.entries(fields)) {
    const input = form.querySelector(`[name="${CSS.escape(name)}"]`);
    if (!input || typeof msg !== 'string') continue;
    const p = document.createElement('p');
    p.className = 'field-error';
    p.dataset.fieldError = '';
    p.id = `${input.id || name}-error`;
    p.textContent = msg;
    input.setAttribute('aria-invalid', 'true');
    input.setAttribute('aria-describedby', p.id);
    input.closest('.field')?.append(p) ?? input.after(p);
    first ??= input;
  }
  first?.focus();
}
