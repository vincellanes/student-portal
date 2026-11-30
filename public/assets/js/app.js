// Shared behaviour for every authenticated page.
import { api, ApiError } from './lib/api.js';
import { confirmDialog, toast, showFieldErrors, iconSvg } from './lib/ui.js';
import './password-toggle.js';

// Mobile navigation toggle
const shell = document.querySelector('[data-shell]');
const toggle = document.querySelector('[data-nav-toggle]');
const backdrop = document.querySelector('[data-nav-close]');
function setNav(open) {
  shell?.classList.toggle('nav-open', open);
  toggle?.setAttribute('aria-expanded', String(open));
  if (backdrop) backdrop.hidden = !open;
  if (open) document.querySelector('#sidebar .nav-link')?.focus();
}
toggle?.addEventListener('click', () => setNav(!shell.classList.contains('nav-open')));
backdrop?.addEventListener('click', () => { setNav(false); toggle?.focus(); });
document.addEventListener('keydown', (e) => {
  if (e.key === 'Escape' && shell?.classList.contains('nav-open')) { setNav(false); toggle?.focus(); }
});

// Auto-dismiss server flash toasts
document.querySelectorAll('[data-toasts] .toast').forEach((t) => setTimeout(() => t.remove(), 6000));

/**
 * Declarative JSON forms used by admin/teacher pages:
 * <form data-api="/api/..." data-method="POST" data-confirm="..." data-reason data-reload>
 * Inputs are serialised to JSON (numbers stay strings; the server validates).
 */
document.addEventListener('submit', async (e) => {
  const form = e.target.closest('form[data-api]');
  if (!form) return;
  e.preventDefault();
  const btn = form.querySelector('[type=submit]');
  const body = {};
  for (const el of form.elements) {
    if (!el.name || el.disabled || el.name === '_csrf') continue;
    if (el.type === 'checkbox') body[el.name] = el.checked;
    else if (el.dataset.bool !== undefined) body[el.name] = el.value === '1' || el.value === 'true';
    else if (el.type !== 'submit' && el.type !== 'button') body[el.name] = el.value;
  }
  if (form.dataset.confirm !== undefined) {
    const ok = await confirmDialog({
      title: form.dataset.confirmTitle || 'Please confirm',
      message: form.dataset.confirm,
      confirmLabel: form.dataset.confirmLabel || 'Confirm',
      danger: form.dataset.danger !== undefined,
      requireReason: form.dataset.reason !== undefined,
    });
    if (!ok) return;
    if (form.dataset.reason !== undefined) body.reason = ok.reason;
  }
  btn?.setAttribute('disabled', '');
  try {
    const data = await api(form.dataset.api, { method: form.dataset.method || 'POST', body });
    showFieldErrors(form, {});
    form.dispatchEvent(new CustomEvent('api:success', { detail: data, bubbles: true }));
    if (form.dataset.success) sessionStorageSafe(form.dataset.success);
    if (form.dataset.reload !== undefined) window.location.reload();
    else if (form.dataset.success) toast(form.dataset.success, 'success');
  } catch (err) {
    if (err instanceof ApiError && err.fields && Object.keys(err.fields).length) showFieldErrors(form, err.fields);
    toast(err.message || 'Request failed.', 'error');
  } finally {
    btn?.removeAttribute('disabled');
  }
});

// Carry a success message across a reload.
function sessionStorageSafe(msg) {
  try { sessionStorage.setItem('dtech:flash', msg); } catch { /* storage unavailable */ }
}
try {
  const m = sessionStorage.getItem('dtech:flash');
  if (m) { sessionStorage.removeItem('dtech:flash'); toast(m, 'success'); }
} catch { /* ignore */ }

// Selects that navigate on change: <select data-nav-select="param">
document.querySelectorAll('select[data-nav-select]').forEach((sel) => {
  sel.addEventListener('change', () => {
    const url = new URL(window.location.href);
    url.searchParams.set(sel.dataset.navSelect, sel.value);
    for (const k of (sel.dataset.navReset || '').split(',').filter(Boolean)) url.searchParams.delete(k);
    window.location.assign(url.toString());
  });
});

// Row overflow menus (<details class="row-menu">): close on Escape, outside click, or after choosing a navigating item.
document.addEventListener('click', (e) => {
  const inside = e.target.closest('.row-menu');
  document.querySelectorAll('.row-menu[open]').forEach((m) => {
    if (m !== inside) { m.open = false; return; }
    // Buttons that open a confirm dialog keep the menu open so focus can return to them; the rest close it.
    if (e.target.closest('[data-new-version], .row-menu-list a')) setTimeout(() => { m.open = false; }, 0);
  });
});
document.addEventListener('keydown', (e) => {
  if (e.key !== 'Escape') return;
  const m = document.querySelector('.row-menu[open]');
  if (m) { m.open = false; m.querySelector('summary')?.focus(); }
});

/**
 * Save-state feedback for JSON forms marked <form data-api="..." data-dirty-save>:
 * the submit button stays disabled until a value differs from what was last saved,
 * and a brief "Saved" note appears after a successful request. The request itself is untouched.
 */
document.querySelectorAll('form[data-dirty-save]').forEach((form) => {
  const btn = form.querySelector('[type=submit]');
  if (!btn) return;
  const snapshot = () => JSON.stringify([...form.elements].filter((el) => el.name && el.name !== '_csrf').map((el) => (el.type === 'checkbox' ? el.checked : el.value)));
  let saved = snapshot();
  let note = null;
  let timer = null;
  const sync = () => { btn.disabled = snapshot() === saved; };
  sync();
  form.addEventListener('input', sync);
  form.addEventListener('change', sync);
  form.addEventListener('api:success', () => {
    saved = snapshot();
    // The shared submit handler re-enables the button in its `finally`; settle after it has run.
    queueMicrotask(sync);
    note?.remove();
    clearTimeout(timer);
    note = document.createElement('span');
    note.className = 'saved-note';
    note.setAttribute('role', 'status');
    note.innerHTML = `${iconSvg('check')}<span>Saved</span>`;
    btn.after(note);
    timer = setTimeout(() => { note?.remove(); note = null; }, 2500);
  });
});
