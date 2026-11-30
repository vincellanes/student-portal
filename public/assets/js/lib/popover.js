// Shared plumbing for fixed-position popovers (row "More" menu, enhanced selects).
// Positioning is written to CSS variables (--menu-x / --menu-y, optionally --pop-max); the look lives in components.css.

export const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)');

/**
 * Position `pop` (position: fixed) against `anchor`'s rect: 4px below it, flipped above when it would
 * overflow the viewport, clamped to 8px margins. `align` 'end' right-aligns to the anchor, 'start' left-aligns.
 * `fitHeight` also caps the list height (--pop-max) to the room on the chosen side.
 * `keepSide` repositions an open popover without changing its side, so the entrance animation isn't replayed.
 */
export function placePopover(pop, anchor, { align = 'end', fitHeight = false, keepSide = false } = {}) {
  const gap = 4;
  const margin = 8;
  const r = anchor.getBoundingClientRect();
  if (fitHeight) pop.style.removeProperty('--pop-max');
  const w = pop.offsetWidth;
  let h = pop.offsetHeight;
  const vw = document.documentElement.clientWidth;
  const vh = window.innerHeight;
  const rawX = align === 'end' ? r.right - w : r.left;
  const x = Math.min(Math.max(rawX, margin), Math.max(margin, vw - w - margin));
  const below = vh - margin - (r.bottom + gap);
  const above = r.top - gap - margin;
  let placement = 'bottom';
  if (keepSide) placement = pop.dataset.placement === 'top' ? 'top' : 'bottom';
  else if (h > below && above > below) placement = 'top';
  const room = placement === 'top' ? above : below;
  if (fitHeight && h > room) {
    pop.style.setProperty('--pop-max', Math.max(96, Math.floor(room - 10)) + 'px');
    h = pop.offsetHeight;
  }
  let y;
  if (placement === 'top') y = r.top - gap - h;
  else y = r.bottom + gap;
  y = Math.max(margin, Math.min(y, Math.max(margin, vh - h - margin)));
  pop.dataset.placement = placement;
  pop.style.setProperty('--menu-x', x + 'px');
  pop.style.setProperty('--menu-y', y + 'px');
  pop.dataset.ready = '';
}

/** True once the anchor has left the viewport entirely. */
export function anchorGone(anchor) {
  const r = anchor.getBoundingClientRect();
  return r.bottom < 0 || r.top > window.innerHeight || r.right < 0 || r.left > document.documentElement.clientWidth;
}

/**
 * Run `done` after the `closing` animation on `el`. Immediate unless `animate`; the animated path always
 * completes (animationend, then a 150ms fallback; none under reduced motion).
 */
export function closePopover(el, done, animate = false) {
  if (!animate || !el || reduceMotion.matches) { el?.classList.remove('closing'); done(); return; }
  if (el.classList.contains('closing')) return;
  let finished = false;
  const finish = () => { if (finished) return; finished = true; el.classList.remove('closing'); done(); };
  el.classList.add('closing');
  el.addEventListener('animationend', finish, { once: true });
  setTimeout(finish, 150);
}

/**
 * Call `fn` (once per frame) on scroll and resize, so open popovers follow their anchor instead of closing
 * (phone address bars resize the viewport while scrolling). Scrolling inside a popover itself is ignored.
 */
export function onViewportChange(fn) {
  let frame = 0;
  const queue = () => { if (!frame) frame = requestAnimationFrame(() => { frame = 0; fn(); }); };
  document.addEventListener('scroll', (e) => {
    if (e.target instanceof Element && e.target.closest('.row-menu-list, .sel-pop')) return;
    queue();
  }, true);
  window.addEventListener('resize', queue);
  window.visualViewport?.addEventListener('resize', queue);
}
