"""
UI baseline / comparison capture (Gizmo UI adoption spec §3, §8).

For every page of every role this records:
  * full-page screenshots at 320, 375, 768, 1024 and 1440px
  * a functional inventory: forms (action/method/data-api), fields (tag/name/type/id),
    buttons (type/text/data-*), links (href/text), all data-* hooks used by JavaScript
  * page-level horizontal overflow per viewport

Usage (fresh synthetic seed required):
    python3 tests/e2e/capture.py <base_url> <out_dir>
Then compare two runs with:  python3 tests/e2e/capture.py --diff <before_dir> <after_dir>
"""
import json
import re
import sys
from pathlib import Path

PW = "DTechDemo2026"
WIDTHS = [320, 375, 768, 1024, 1440]

PAGES = {
    "guest": [("login", "/login"), ("error-404-guest", "/no-such-page")],
    "136500000001": [
        ("learner-dashboard", "/learner/dashboard"),
        ("learner-grades", "/learner/grades"),
        ("learner-calculator", "/learner/calculator"),
        ("learner-reviewers", "/learner/reviewers"),
        ("learner-profile", "/learner/profile"),
        ("password", "/password"),
        ("error-404-auth", "/no-such-page"),
    ],
    "teacher.reyes": [
        ("teacher-dashboard", "/teacher/dashboard"),
        ("teacher-grades", "/teacher/grades"),
        ("teacher-reviewers", "/teacher/reviewers"),
    ],
    "adviser.santos": [
        ("adviser-dashboard", "/admin/dashboard"),
        ("adviser-rosters", "/admin/rosters"),
        ("adviser-subjects", "/admin/subjects"),
        ("adviser-subjects-catalog", "/admin/subjects?tab=catalog"),
        ("adviser-grade-locks", "/admin/grade-locks"),
        ("adviser-encoding", "/teacher/grades"),
    ],
    "ictadmin": [
        ("admin-dashboard", "/admin/dashboard"),
        ("admin-rosters", "/admin/rosters"),
        ("admin-rosters-sections", "/admin/rosters?tab=sections"),
        ("admin-rosters-years", "/admin/rosters?tab=years"),
        ("admin-subjects", "/admin/subjects"),
        ("admin-subjects-catalog", "/admin/subjects?tab=catalog"),
        ("admin-grade-locks", "/admin/grade-locks?status=all"),
        ("admin-accounts", "/admin/accounts"),
        ("admin-audit-logs", "/admin/audit-logs"),
        ("admin-reviewers", "/teacher/reviewers"),
    ],
}

# Wait for dynamically rendered content so it is part of the inventory/screenshot.
WAIT_FOR = {
    "learner-grades": "[data-grades-body] table",
    "learner-calculator": "[data-calc-body] table",
    "learner-reviewers": ".rev-card",
    "teacher-grades": "[data-enc-body] table",
    "adviser-encoding": "[data-enc-body] table",
}

INVENTORY_JS = r"""
() => {
  const norm = (s) => (s || '').replace(/\s+/g, ' ').trim();
  const href = (h) => (h || '').replace(/[?&]v=[0-9a-f]+/, '');
  const dataAttrs = (el) => [...el.attributes].filter(a => a.name.startsWith('data-'))
      .map(a => a.name + (['data-api','data-method','data-nav-select','data-decide','data-review-lock','data-progress',
        'data-reset-password','data-new-version','data-learner','data-s','data-q','data-final','data-tier'].includes(a.name) ? '=' + a.value : ''))
      .sort().join(',');
  const items = new Set();
  document.querySelectorAll('form').forEach(f => items.add(`form action=${href(f.getAttribute('action'))} method=${f.getAttribute('method')||''} ${dataAttrs(f)}`));
  document.querySelectorAll('input,select,textarea').forEach(i => {
    if (i.name === '_csrf') { items.add('field _csrf'); return; }
    items.add(`field ${i.tagName.toLowerCase()} name=${i.name||''} type=${i.type||''} id=${i.id||''} ${dataAttrs(i)}`);
  });
  document.querySelectorAll('select').forEach(s => items.add(`options #${s.id||s.name}: ${[...s.options].map(o => o.value + '=' + norm(o.textContent)).join('|')}`));
  document.querySelectorAll('button').forEach(b => items.add(`button type=${b.type} text=${norm(b.textContent)} ${dataAttrs(b)}`));
  document.querySelectorAll('a[href]').forEach(a => items.add(`link ${href(a.getAttribute('href'))} text=${norm(a.textContent)}`));
  document.querySelectorAll('*').forEach(el => [...el.attributes].forEach(a => { if (a.name.startsWith('data-')) items.add('hook ' + a.name); }));
  document.querySelectorAll('th').forEach(t => items.add('th ' + norm(t.textContent)));
  document.querySelectorAll('h1,h2,h3').forEach(h => items.add(h.tagName.toLowerCase() + ' ' + norm(h.textContent)));
  document.querySelectorAll('[aria-label],[aria-live],[role]').forEach(e => items.add(`a11y ${e.tagName.toLowerCase()} ${e.getAttribute('aria-label')||''} ${e.getAttribute('aria-live')||''} ${e.getAttribute('role')||''}`));
  return [...items].sort();
}
"""


def capture(base, out):
    from playwright.sync_api import sync_playwright
    out = Path(out)
    (out / "shots").mkdir(parents=True, exist_ok=True)
    inventory, overflow, errors = {}, {}, []
    with sync_playwright() as p:
        browser = p.chromium.launch()
        for user, pages in PAGES.items():
            for width in WIDTHS:
                ctx = browser.new_context(viewport={"width": width, "height": 900})
                page = ctx.new_page()
                page.on("pageerror", lambda e: errors.append(str(e)))
                page.on("console", lambda m: errors.append(m.text) if m.type == "error" and "404" not in m.text else None)
                if user != "guest":
                    page.goto(f"{base}/login")
                    page.fill("#identifier", user)
                    page.fill("#password", PW)
                    page.click("button[type=submit]")
                    page.wait_for_load_state("networkidle")
                for name, path in pages:
                    page.goto(base + path)
                    page.wait_for_load_state("networkidle")
                    if name in WAIT_FOR:
                        page.wait_for_selector(WAIT_FOR[name])
                    page.wait_for_timeout(150)
                    ov = page.evaluate("document.documentElement.scrollWidth - document.documentElement.clientWidth")
                    overflow[f"{name}@{width}"] = ov
                    page.screenshot(path=str(out / "shots" / f"{name}-{width}.png"), full_page=True)
                    if width == 1440:
                        inventory[name] = page.evaluate(INVENTORY_JS)
                # dialogs / opened states (desktop + mobile)
                if user == "adviser.santos" and width in (375, 1440):
                    page.goto(base + "/admin/grade-locks")
                    page.locator("[data-review-lock]").first.click()
                    page.wait_for_selector("[data-review-body] table")
                    page.screenshot(path=str(out / "shots" / f"dialog-verify-{width}.png"))
                    if width == 1440:
                        inventory["dialog-verify"] = page.evaluate(INVENTORY_JS)
                    page.click('[data-decide="return"]')
                    page.wait_for_timeout(150)
                    page.screenshot(path=str(out / "shots" / f"dialog-confirm-reason-{width}.png"))
                    page.click("[data-confirm-cancel]")
                if user == "136500000001" and width in (375, 768):
                    page.goto(base + "/learner/dashboard")
                    page.click("[data-nav-toggle]")
                    page.wait_for_timeout(300)
                    page.screenshot(path=str(out / "shots" / f"nav-open-{width}.png"))
                if user == "136500000001" and width == 1440:
                    page.goto(base + "/learner/calculator")
                    page.wait_for_selector("input.target-input")
                    page.fill("[data-calc-fill]", "96")
                    page.click("[data-calc-fill-btn]")
                    page.wait_for_timeout(100)
                    page.screenshot(path=str(out / "shots" / "learner-calculator-filled-1440.png"), full_page=True)
                if user == "teacher.reyes" and width == 1440:
                    page.goto(base + "/teacher/reviewers")
                    page.locator("[data-edit]").first.click()
                    page.wait_for_timeout(150)
                    page.screenshot(path=str(out / "shots" / "dialog-edit-reviewer-1440.png"))
                ctx.close()
        browser.close()
    (out / "inventory.json").write_text(json.dumps(inventory, indent=1, ensure_ascii=False))
    (out / "overflow.json").write_text(json.dumps(overflow, indent=1))
    (out / "console-errors.json").write_text(json.dumps(errors, indent=1))
    bad = {k: v for k, v in overflow.items() if v > 1}
    print(f"captured {len(inventory)} inventories, {len(list((out / 'shots').glob('*.png')))} screenshots; "
          f"overflowing views: {bad or 'none'}; console errors: {len(errors)}")


def diff(before, after):
    a = json.loads(Path(before, "inventory.json").read_text())
    b = json.loads(Path(after, "inventory.json").read_text())
    problems = 0
    for page in sorted(set(a) | set(b)):
        ra, rb = set(a.get(page, [])), set(b.get(page, []))
        missing, added = sorted(ra - rb), sorted(rb - ra)
        if missing or added:
            print(f"\n[{page}]")
            for m in missing:
                print("  - " + m)
                problems += 1
            for m in added:
                print("  + " + m)
                problems += 1
    print(f"\ninventory differences: {problems}")
    return problems


if __name__ == "__main__":
    if sys.argv[1] == "--diff":
        sys.exit(1 if diff(sys.argv[2], sys.argv[3]) else 0)
    capture(sys.argv[1].rstrip("/"), sys.argv[2])
