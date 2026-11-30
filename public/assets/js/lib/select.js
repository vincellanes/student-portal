// Progressive enhancement: every native single <select> gets a shadcn/ui-style Select (button trigger + listbox popover).
// The native <select> stays in the form, visually hidden, as the source of truth: it holds the value, takes part in
// validation / submit / reset, and receives bubbling `input` + `change` events when the user picks an option.
// Pattern: WAI-ARIA select-only combobox. Focus stays on the trigger; the highlighted option is `aria-activedescendant`.
// Opt out with <select data-native>. Selects added later are picked up by a MutationObserver (or call enhanceSelects(root)).
import { iconSvg } from './ui.js';
import { placePopover, anchorGone, closePopover, onViewportChange } from './popover.js';

const SELECTOR = 'select:not([multiple]):not([size]):not([data-native])';
const VALUE = Object.getOwnPropertyDescriptor(HTMLSelectElement.prototype, 'value');
const INDEX = Object.getOwnPropertyDescriptor(HTMLSelectElement.prototype, 'selectedIndex');
const instances = new WeakMap();
let seq = 0;
let current = null; // the open instance (only one at a time)
let observer = null;

const el = (tag, className, text) => {
  const n = document.createElement(tag);
  if (className) n.className = className;
  if (text !== undefined) n.textContent = text;
  return n;
};

class EnhancedSelect {
  constructor(select) {
    this.select = select;
    this.n = ++seq;
    this.isOpen = false;
    this.recs = [];
    this.hi = null;
    this.buffer = '';
    this.bufferTimer = 0;

    const t = el('button', 'sel-trigger');
    t.type = 'button';
    t.setAttribute('role', 'combobox');
    t.setAttribute('aria-haspopup', 'listbox');
    t.setAttribute('aria-expanded', 'false');
    t.setAttribute('aria-controls', `sel-list-${this.n}`);
    this.valueEl = el('span', 'sel-value');
    this.valueEl.id = `sel-value-${this.n}`;
    t.append(this.valueEl);
    t.insertAdjacentHTML('beforeend', iconSvg('chevron-down'));
    this.trigger = t;

    const label = select.labels?.[0];
    if (label) {
      if (!label.id) label.id = `sel-label-${this.n}`;
      this.labelId = label.id;
      t.setAttribute('aria-labelledby', `${label.id} ${this.valueEl.id}`);
    } else if (select.getAttribute('aria-label')) {
      t.setAttribute('aria-label', select.getAttribute('aria-label'));
    }
    const described = select.getAttribute('aria-describedby');
    if (described) t.setAttribute('aria-describedby', described);

    select.before(t);
    select.classList.add('sel-native');
    select.tabIndex = -1;
    select.setAttribute('aria-hidden', 'true');

    this.patchProps();
    this.bind();
    this.sync();
  }

  // JS that assigns select.value / selectedIndex must refresh the trigger. Patch this instance only.
  patchProps() {
    const self = this;
    Object.defineProperty(this.select, 'value', {
      configurable: true,
      get() { return VALUE.get.call(this); },
      set(v) { VALUE.set.call(this, v); self.sync(); },
    });
    Object.defineProperty(this.select, 'selectedIndex', {
      configurable: true,
      get() { return INDEX.get.call(this); },
      set(v) { INDEX.set.call(this, v); self.sync(); },
    });
  }

  bind() {
    const { select, trigger: t } = this;
    // <label for> and validation focus land on the hidden select; hand them to the trigger.
    select.addEventListener('focus', () => t.focus());
    // A label click would otherwise activate the hidden native select (Chrome opens its picker, mispositioned).
    [...(select.labels || [])].forEach((l) => l.addEventListener('click', (e) => { e.preventDefault(); t.focus(); }));
    select.addEventListener('change', () => { this.flagged = false; this.sync(); });
    select.addEventListener('invalid', () => { this.flagged = true; this.sync(); });
    select.form?.addEventListener('reset', () => setTimeout(() => this.sync(), 0));

    t.addEventListener('click', () => { if (this.isOpen) this.close(true); else this.open(); });
    t.addEventListener('keydown', (e) => this.onKey(e));
    // Space activates on keyup; keydown already handled it.
    t.addEventListener('keyup', (e) => { if (e.key === ' ') e.preventDefault(); });
    t.addEventListener('blur', () => { if (this.isOpen) this.close(false); });
  }

  // ------------------------------------------------------------------ state
  sync() {
    const { select, trigger: t } = this;
    const opt = select.options[INDEX.get.call(select)];
    this.valueEl.textContent = opt ? opt.textContent.trim() : '';
    t.toggleAttribute('data-placeholder', !opt || opt.value === '');
    t.disabled = select.disabled || !!select.closest('fieldset:disabled');
    t.hidden = select.hidden;
    t.setAttribute('aria-required', String(select.required));
    let invalid = this.flagged || select.getAttribute('aria-invalid') === 'true';
    if (!invalid) { try { invalid = select.matches(':user-invalid'); } catch { /* unsupported */ } }
    if (invalid) t.setAttribute('aria-invalid', 'true'); else t.removeAttribute('aria-invalid');
    if (this.isOpen) {
      if (t.disabled || !t.isConnected) this.close(false);
      else this.buildList();
    }
  }

  entries() {
    const out = [];
    for (const child of this.select.children) {
      if (child.hidden) continue;
      if (child.tagName === 'OPTION') out.push({ opt: child });
      else if (child.tagName === 'OPTGROUP') {
        out.push({ group: child });
        for (const o of child.children) if (o.tagName === 'OPTION' && !o.hidden) out.push({ opt: o, inGroup: child });
      }
    }
    return out;
  }

  buildList() {
    const hadHi = this.hi?.opt;
    const old = this.pop;
    const pop = el('div', 'sel-pop');
    const list = el('div', 'sel-items');
    list.id = `sel-list-${this.n}`;
    list.setAttribute('role', 'listbox');
    if (this.labelId) list.setAttribute('aria-labelledby', this.labelId);
    else list.setAttribute('aria-label', this.trigger.getAttribute('aria-label') || '');
    pop.append(list);
    this.recs = [];
    let groupEl = null;
    let groupN = 0;
    let first = true;
    for (const entry of this.entries()) {
      if (entry.group) {
        if (!first) { const sep = el('div', 'sel-sep'); sep.setAttribute('aria-hidden', 'true'); list.append(sep); }
        groupEl = el('div');
        groupEl.setAttribute('role', 'group');
        const lbl = el('div', 'sel-label', entry.group.label);
        lbl.id = `sel-g-${this.n}-${++groupN}`;
        groupEl.setAttribute('aria-labelledby', lbl.id);
        groupEl.append(lbl);
        list.append(groupEl);
        first = false;
        continue;
      }
      if (!entry.inGroup) groupEl = null;
      const { opt } = entry;
      const node = el('div', 'sel-opt');
      node.id = `sel-opt-${this.n}-${this.recs.length + 1}`;
      node.setAttribute('role', 'option');
      const selected = opt.selected;
      node.setAttribute('aria-selected', String(selected));
      const disabled = opt.disabled || !!opt.parentElement?.disabled;
      if (disabled) node.setAttribute('aria-disabled', 'true');
      node.append(el('span', 'sel-text', opt.textContent.trim()));
      if (selected) node.insertAdjacentHTML('beforeend', iconSvg('check'));
      (groupEl || list).append(node);
      first = false;
      this.recs.push({ opt, node, disabled });
    }
    pop.addEventListener('mousedown', (e) => e.preventDefault()); // keep focus on the trigger (also scrollbar drags)
    pop.addEventListener('pointermove', (e) => {
      const rec = this.recs.find((r) => r.node === e.target.closest('.sel-opt'));
      if (rec && !rec.disabled && rec !== this.hi) this.highlight(rec, false);
    });
    pop.addEventListener('click', (e) => {
      const rec = this.recs.find((r) => r.node === e.target.closest('.sel-opt'));
      if (rec && !rec.disabled) this.choose(rec);
    });
    if (old?.isConnected) {
      old.replaceWith(pop);
      pop.dataset.placement = old.dataset.placement || 'bottom';
      pop.style.cssText = old.style.cssText;
      pop.dataset.ready = '';
    }
    this.pop = pop;
    this.hi = null;
    this.highlight(this.recs.find((r) => r.opt === hadHi) || this.selectedRec() || this.enabled()[0] || null, true);
  }

  selectedRec() { return this.recs.find((r) => r.opt.selected && !r.disabled) || this.recs.find((r) => r.opt.selected); }
  enabled() { return this.recs.filter((r) => !r.disabled); }

  // ------------------------------------------------------------------ open / close
  open() {
    if (this.isOpen || this.trigger.disabled) return;
    current?.close(false);
    this.isOpen = true;
    current = this;
    this.trigger.setAttribute('aria-expanded', 'true');
    this.buildList();
    // Inside a modal <dialog> (top layer) the popover must live in the dialog, or it opens behind it.
    (this.trigger.closest('dialog') || document.body).append(this.pop);
    this.place(false);
    this.reveal();
  }

  place(keepSide) {
    const { pop, trigger: t } = this;
    pop.style.minWidth = Math.max(144, Math.round(t.getBoundingClientRect().width)) + 'px';
    placePopover(pop, t, { align: 'start', fitHeight: true, keepSide });
  }

  close(animate = false) {
    if (!this.isOpen) return;
    this.isOpen = false;
    if (current === this) current = null;
    this.trigger.setAttribute('aria-expanded', 'false');
    this.trigger.removeAttribute('aria-activedescendant');
    const pop = this.pop;
    clearTimeout(this.bufferTimer);
    this.buffer = '';
    closePopover(pop, () => pop.remove(), animate);
  }

  highlight(rec, scroll = true) {
    this.recs.forEach((r) => r.node.removeAttribute('data-highlighted'));
    this.hi = rec;
    if (!rec) { this.trigger.removeAttribute('aria-activedescendant'); return; }
    rec.node.setAttribute('data-highlighted', '');
    this.trigger.setAttribute('aria-activedescendant', rec.node.id);
    if (scroll && this.pop?.isConnected) this.reveal();
  }

  // Scroll the highlighted option into view inside the list only (never the page).
  reveal() {
    const node = this.hi?.node;
    const list = this.pop?.querySelector('.sel-items');
    if (!node || !list) return;
    const top = node.offsetTop;
    const bottom = top + node.offsetHeight;
    // offsetTop is relative to the nearest positioned ancestor (the fixed popover); the list starts at its own offset.
    const base = list.offsetTop;
    const rel = top - base;
    if (rel - 4 < list.scrollTop) list.scrollTop = Math.max(0, rel - 4);
    else if (bottom - base + 4 > list.scrollTop + list.clientHeight) list.scrollTop = bottom - base + 4 - list.clientHeight;
  }

  // Commit an option to the native select, announce it like a native change, then close.
  commit(opt) {
    const { select } = this;
    const changed = INDEX.get.call(select) !== opt.index;
    if (changed) INDEX.set.call(select, opt.index);
    this.sync();
    if (changed) {
      select.dispatchEvent(new Event('input', { bubbles: true }));
      select.dispatchEvent(new Event('change', { bubbles: true }));
    }
  }

  choose(rec) {
    this.commit(rec.opt);
    this.close(true);
    this.trigger.focus();
  }

  // ------------------------------------------------------------------ keyboard
  move(to) {
    const en = this.enabled();
    if (!en.length) return;
    const cur = en.indexOf(this.hi);
    let next;
    if (to === 'first') next = en[0];
    else if (to === 'last') next = en[en.length - 1];
    else if (to === 'next') next = en[Math.min(cur + 1, en.length - 1)];
    else next = en[Math.max(cur - 1, 0)];
    this.highlight(next);
  }

  typeahead(ch) {
    clearTimeout(this.bufferTimer);
    this.buffer += ch.toLowerCase();
    this.bufferTimer = setTimeout(() => { this.buffer = ''; }, 700);
    const recs = this.isOpen ? this.enabled() : [...this.select.options].map((opt) => ({ opt, disabled: opt.disabled }));
    const live = recs.filter((r) => !r.disabled);
    if (!live.length) return;
    const repeated = [...this.buffer].every((c) => c === this.buffer[0]);
    const needle = repeated ? this.buffer[0] : this.buffer;
    const from = this.isOpen ? live.indexOf(this.hi) : live.findIndex((r) => r.opt.selected);
    const start = repeated && this.buffer.length > 1 ? from + 1 : Math.max(from, 0);
    for (let i = 0; i < live.length; i++) {
      const r = live[(start + i) % live.length];
      if (r.opt.textContent.trim().toLowerCase().startsWith(needle)) {
        if (this.isOpen) this.highlight(r); else this.commit(r.opt);
        return;
      }
    }
  }

  onKey(e) {
    if (e.ctrlKey || e.metaKey || e.altKey) return;
    const k = e.key;
    if (!this.isOpen) {
      if (k === 'ArrowDown' || k === 'ArrowUp' || k === 'Enter' || (k === ' ' && !this.buffer)) { e.preventDefault(); this.open(); }
      else if (k.length === 1 && k !== ' ') { e.preventDefault(); this.typeahead(k); }
      return;
    }
    if (k === 'Escape') { e.preventDefault(); e.stopPropagation(); this.close(true); }
    else if (k === 'Tab') this.close(false);
    else if (k === 'ArrowDown') { e.preventDefault(); this.move('next'); }
    else if (k === 'ArrowUp') { e.preventDefault(); this.move('prev'); }
    else if (k === 'Home') { e.preventDefault(); this.move('first'); }
    else if (k === 'End') { e.preventDefault(); this.move('last'); }
    else if (k === 'Enter' || (k === ' ' && !this.buffer)) { e.preventDefault(); if (this.hi) this.choose(this.hi); else this.close(true); }
    else if (k.length === 1) { e.preventDefault(); this.typeahead(k); }
  }
}

function enhance(select) {
  if (instances.has(select) || !select.matches(SELECTOR)) return;
  instances.set(select, new EnhancedSelect(select));
}

function scan(root) {
  if (root.nodeType !== 1 && root.nodeType !== 9) return;
  if (root.nodeType === 1 && root.matches(SELECTOR)) enhance(root);
  root.querySelectorAll(SELECTOR).forEach(enhance);
}

/** Enhance every eligible select under `root` (default: the document) and watch for later changes. */
export function enhanceSelects(root = document) {
  scan(root);
  if (observer) return;
  // One observer keeps triggers in step with their native select: options replaced or edited, disabled / hidden /
  // required / aria-invalid changes (on the select or a disabled fieldset), and selects inserted later.
  observer = new MutationObserver((records) => {
    const touched = new Set();
    for (const rec of records) {
      rec.addedNodes?.forEach((n) => { if (n.nodeType === 1) scan(n); });
      const target = rec.target.nodeType === 1 ? rec.target : rec.target.parentElement;
      if (!target) continue;
      if (rec.type === 'attributes' && target.tagName === 'FIELDSET') target.querySelectorAll('select').forEach((s) => touched.add(s));
      const sel = target.closest('select');
      if (sel) touched.add(sel);
    }
    touched.forEach((s) => instances.get(s)?.sync());
  });
  observer.observe(document.documentElement, {
    childList: true, subtree: true, characterData: true,
    attributes: true, attributeFilter: ['disabled', 'hidden', 'required', 'aria-invalid', 'selected', 'value', 'label'],
  });
}

// Outside click closes; scroll / resize follow the trigger and close once it leaves the viewport.
document.addEventListener('pointerdown', (e) => {
  if (current && !current.pop.contains(e.target) && !current.trigger.contains(e.target)) current.close(true);
}, true);
onViewportChange(() => {
  if (!current) return;
  if (anchorGone(current.trigger)) current.close(false);
  else current.place(true);
});
