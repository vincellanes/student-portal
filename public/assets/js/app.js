// Shared behaviour for every authenticated page.
import { api, ApiError } from './lib/api.js';
import { confirmDialog, toast, showFieldErrors, iconSvg, settleToast } from './lib/ui.js';
import { placePopover, anchorGone, closePopover, onViewportChange } from './lib/popover.js';
import { enhanceSelects } from './lib/select.js';
import './password-toggle.js';

// Mobile navigation toggle
const shell = document.querySelector('[data-shell]');
const toggle = document.querySelector('[data-nav-toggle]');
const backdrop = document.querySelector('[data-nav-close]');
const mainCol = document.querySelector('.main-col');
function setNav(open) {
  shell?.classList.toggle('nav-open', open);
  // While the drawer is open, the page behind it must not take focus or be read by assistive tech.
  if (mainCol) mainCol.inert = open;
  toggle?.setAttribute('aria-expanded', String(open));
  if (backdrop) backdrop.hidden = !open;
  if (open) document.querySelector('#sidebar .nav-link')?.focus();
}
toggle?.addEventListener('click', () => setNav(!shell.classList.contains('nav-open')));
backdrop?.addEventListener('click', () => { setNav(false); toggle?.focus(); });
document.addEventListener('keydown', (e) => {
  if (e.key === 'Escape' && shell?.classList.contains('nav-open')) { setNav(false); toggle?.focus(); }
});

// A drawer left open while the window grows past the phone layout would leave the page inert.
window.matchMedia('(min-width: 961px)').addEventListener('change', (e) => { if (e.matches) setNav(false); });

// Server flash toasts: success/info fade after 6 s, errors stay until dismissed
document.querySelectorAll('[data-toasts] .toast').forEach((t) => settleToast(t, t.classList.contains('toast-error') ? 'error' : 'info'));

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

// Row overflow menus (<details class="row-menu">): a fixed overlay positioned from the summary's rect (see components.css),
// styled as a shadcn-style popover. Menu pattern: focus moves onto the real buttons (arrow keys, Home/End; Enter/Space click natively).
// Closes on Escape, Tab, outside click, scroll, resize, or after choosing a navigating item. Without JS it stays a plain list.
document.documentElement.classList.add('rm-js');
let rmSeq = 0;
const rmOptions = (menu) => [...menu.querySelectorAll('.rm-items [role="menuitem"]')];

// Immediate unless `animate` (see closePopover). If focus was on an item (e.g. restored there after a cancelled
// confirm dialog), hand it back to the summary rather than letting it fall to <body> when the list hides.
function hideMenu(menu, list) {
  const hadFocus = list?.contains(document.activeElement);
  menu.open = false;
  if (hadFocus) menu.querySelector('summary')?.focus();
}
function closeMenu(menu, animate = false) {
  if (!menu.open) return;
  const list = menu.querySelector('.row-menu-list');
  if (!list) { hideMenu(menu, list); return; }
  closePopover(list, () => hideMenu(menu, list), animate);
}
const closeMenus = (except, animate = false) => document.querySelectorAll('.row-menu[open]').forEach((m) => { if (m !== except) closeMenu(m, animate); });

// Build the popover parts once: group label, separator before danger items, ARIA.
function buildMenu(menu) {
  const list = menu.querySelector('.row-menu-list');
  if (!list || list.dataset.built !== undefined) return;
  list.dataset.built = '';
  const id = ++rmSeq;
  const label = (menu.querySelector('summary')?.getAttribute('aria-label') || 'Actions').replace(/^More actions/, 'Actions');
  const scroller = document.createElement('div');
  scroller.className = 'rm-items';
  scroller.id = `rm-list-${id}`;
  scroller.setAttribute('role', 'menu');
  scroller.setAttribute('aria-label', label);
  const groupLabel = Object.assign(document.createElement('div'), { className: 'rm-label', textContent: 'Actions' });
  groupLabel.setAttribute('aria-hidden', 'true');
  scroller.append(groupLabel);
  let n = 0;
  [...list.children].forEach((child) => {
    const btn = child.matches('button') ? child : child.querySelector('button');
    if (!btn) return;
    if (child !== btn) child.setAttribute('role', 'none');
    if (btn.classList.contains('btn-quiet-danger')) {
      const sep = Object.assign(document.createElement('div'), { className: 'rm-sep' });
      sep.setAttribute('aria-hidden', 'true');
      scroller.append(sep);
    }
    btn.setAttribute('role', 'menuitem');
    btn.setAttribute('tabindex', '-1');
    btn.id = `rm-opt-${id}-${++n}`;
    scroller.append(child);
  });
  list.replaceChildren(scroller);
}

// Highlight = real focus on the button (menu pattern), so Enter/Space activate it natively.
function highlight(menu, opt, scroll = true) {
  rmOptions(menu).forEach((o) => o.removeAttribute('data-highlighted'));
  if (!opt) return;
  opt.setAttribute('data-highlighted', '');
  opt.focus({ preventScroll: true });
  if (scroll) opt.scrollIntoView({ block: 'nearest' });
}

function placeMenu(menu, keepSide = false) {
  const list = menu.querySelector('.row-menu-list');
  const summary = menu.querySelector('summary');
  if (!list || !summary) return;
  list.style.setProperty('--menu-min', Math.max(180, Math.round(summary.getBoundingClientRect().width) + 28) + 'px');
  placePopover(list, summary, { align: 'end', keepSide });
}
document.addEventListener('toggle', (e) => {
  const menu = e.target;
  if (!(menu instanceof HTMLElement) || !menu.matches('.row-menu')) return;
  const list = menu.querySelector('.row-menu-list');
  list?.removeAttribute('data-ready');
  list?.classList.remove('closing');
  if (!menu.open) return;
  closeMenus(menu);
  buildMenu(menu);
  placeMenu(menu);
  highlight(menu, rmOptions(menu)[0], false);
}, true);
// Scroll and resize follow the row instead of closing; close only once the More button itself has left the viewport.
onViewportChange(() => {
  document.querySelectorAll('.row-menu[open]').forEach((m) => {
    const summary = m.querySelector('summary');
    if (!summary || anchorGone(summary)) { closeMenu(m); return; }
    placeMenu(m, true);
  });
});
document.addEventListener('click', (e) => {
  const inside = e.target.closest('.row-menu');
  document.querySelectorAll('.row-menu[open]').forEach((m) => {
    if (m !== inside) { closeMenu(m, true); return; }
    // Buttons that open a confirm dialog keep the menu open so focus can return to them; the rest close it.
    if (e.target.closest('[data-new-version], .row-menu-list a')) setTimeout(() => closeMenu(m, true), 0);
  });
});
document.addEventListener('pointermove', (e) => {
  const opt = e.target.closest?.('.rm-items [role="menuitem"]');
  if (opt && !opt.hasAttribute('data-highlighted')) highlight(opt.closest('.row-menu'), opt, false);
});
document.addEventListener('keydown', (e) => {
  const menu = document.querySelector('.row-menu[open]');
  if (!menu) return;
  if (e.key === 'Escape') { closeMenu(menu, true); menu.querySelector('summary')?.focus(); return; }
  if (!e.target.closest?.('.rm-items') || !menu.contains(e.target)) return;
  const vis = rmOptions(menu);
  const cur = vis.findIndex((o) => o.hasAttribute('data-highlighted'));
  if (e.key === 'Tab') { closeMenu(menu); menu.querySelector('summary')?.focus(); return; }
  let next;
  if (e.key === 'ArrowDown') next = vis.length ? vis[(cur + 1) % vis.length] : null;
  else if (e.key === 'ArrowUp') next = vis.length ? vis[(cur - 1 + vis.length) % vis.length] : null;
  else if (e.key === 'Home') next = vis[0];
  else if (e.key === 'End') next = vis[vis.length - 1];
  else return;
  e.preventDefault();
  if (next) highlight(menu, next);
});

// Custom selects (shadcn-style listbox) replace every native single-select; the native element stays the source of truth.
enhanceSelects();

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
