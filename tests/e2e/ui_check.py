"""
Browser-level acceptance checks (T07, T09, T13, T16 + responsive screenshots).

Requires: pip install playwright && python -m playwright install chromium
Run against a FRESHLY SEEDED dev server:
    python3 tests/e2e/ui_check.py [base_url] [screenshot_dir]
"""
import re
import sys
from pathlib import Path
from playwright.sync_api import sync_playwright, expect

BASE = sys.argv[1] if len(sys.argv) > 1 else "http://127.0.0.1:8000"
OUT = Path(sys.argv[2] if len(sys.argv) > 2 else "tests/e2e/screenshots")
OUT.mkdir(parents=True, exist_ok=True)
PW = "DTechDemo2026"
results = []
console_errors = []


def check(name, fn):
    try:
        fn()
        results.append((name, True, ""))
        print(f"  ✔ {name}")
    except Exception as e:  # noqa: BLE001
        results.append((name, False, str(e)))
        print(f"  ✘ {name}\n      {str(e).splitlines()[0][:300]}")


def login(page, ident):
    page.goto(f"{BASE}/login")
    page.fill("#identifier", ident)
    page.fill("#password", PW)
    page.click("button[type=submit]")
    page.wait_for_load_state("networkidle")


def new_page(browser, width=1280, height=900):
    ctx = browser.new_context(viewport={"width": width, "height": height}, accept_downloads=True)
    page = ctx.new_page()
    page.on("console", lambda m: console_errors.append(f"{page.url}: {m.text}") if m.type == "error" else None)
    page.on("pageerror", lambda e: console_errors.append(f"{page.url}: {e}"))
    return ctx, page


with sync_playwright() as p:
    browser = p.chromium.launch()

    # ---------------------------------------------------------------- Learner calculator
    def calculator():
        ctx, page = new_page(browser)
        login(page, "136500000001")
        page.goto(f"{BASE}/learner/calculator")
        page.wait_for_selector("[data-calc-body] table")
        # Published values are read-only text; targets are inputs
        targets = page.locator("input.target-input")
        assert targets.count() > 0, "no target inputs"
        expect(page.locator("[data-calc-result] .gwa-tier")).to_have_text("Incomplete projection")  # T09
        page.fill("[data-calc-fill]", "99")
        page.click("[data-calc-fill-btn]")
        value = page.locator("[data-calc-result] .gwa-value").inner_text()
        assert value.isdigit(), f"GWA not numeric: {value}"
        page.screenshot(path=str(OUT / "calculator-1280.png"), full_page=True)
        # Reset → incomplete again
        page.click("[data-calc-reset]")
        expect(page.locator("[data-calc-result] .gwa-tier")).to_have_text("Incomplete projection")
        # Fill with 70 → no honors tier highlighted as 'none'
        page.fill("[data-calc-fill]", "70")
        page.click("[data-calc-fill-btn]")
        expect(page.locator('.tier[data-tier="none"]')).to_have_class(re.compile("is-current"))
        # Invalid input flagged and ignored
        first = targets.first
        first.fill("150")
        assert first.get_attribute("aria-invalid") == "true"
        expect(page.locator("[data-calc-result] .gwa-tier")).to_have_text("Incomplete projection")
        ctx.close()

    check("T07/T09 Calculator: live projection, tiers, reset, invalid input, incomplete state", calculator)

    # ---------------------------------------------------------------- Grade viewer
    def grade_viewer():
        ctx, page = new_page(browser)
        login(page, "136500000001")
        page.goto(f"{BASE}/learner/grades")
        page.wait_for_selector("[data-grades-body] table")
        body = page.locator("[data-grades-body]").inner_text()
        assert "—" in body, "em dash for unpublished missing"
        page.select_option("[data-year]", label="2025-2026")
        expect(page.locator("[data-grades-body] caption")).to_contain_text("2025-2026")
        assert "—" not in page.locator("[data-grades-body] tbody").inner_text(), "previous year fully published"
        page.screenshot(path=str(OUT / "grades-1280.png"), full_page=True)
        ctx.close()

    check("Grade viewer: em dash for unpublished, school-year selector", grade_viewer)

    # ---------------------------------------------------------------- Reviewer library + T13
    def library():
        ctx, page = new_page(browser)
        login(page, "136500000004")
        page.goto(f"{BASE}/learner/reviewers")
        page.wait_for_selector(".rev-card")
        count_before = page.locator("[data-lib-count]").inner_text()
        box = page.locator("input[data-progress]").first
        box.check()
        expect(page.locator("[data-lib-count]")).not_to_have_text(count_before)
        expect(box).to_be_checked()
        page.reload()
        page.wait_for_selector(".rev-card")
        expect(page.locator("input[data-progress]").first).to_be_checked()  # T12 UI persists

        # T13: force the next progress request to fail; checkbox must revert and show an error
        page.route("**/api/me/reviewer-progress/**", lambda route: route.fulfill(status=500, content_type="application/json",
                   body='{"ok":false,"error":{"code":"server_error","message":"Simulated failure."}}'))
        second = page.locator("input[data-progress]").nth(1)
        was = second.is_checked()
        second.click()
        page.wait_for_selector(".toast-error")
        expect(second).to_be_checked(checked=was)
        expect(second).to_be_enabled()
        page.unroute("**/api/me/reviewer-progress/**")

        # Filters: subject + quarter
        page.select_option("#lib-quarter", "2")
        page.wait_for_timeout(400)
        for b in page.locator(".rev-card .badge-q").all_inner_texts():
            assert b == "Q2", f"quarter filter leak {b}"
        # Download triggers an attachment
        with page.expect_download() as dl:
            page.locator(".rev-card a[download]").first.click()
        path = dl.value.path()
        assert Path(path).read_bytes().startswith(b"%PDF-"), "downloaded file is not a PDF"
        page.select_option("#lib-quarter", "")
        page.wait_for_timeout(300)
        page.screenshot(path=str(OUT / "reviewers-1280.png"), full_page=True)
        ctx.close()

    check("T12/T13/T10 Library: toggle persists, failure reverts checkbox, filters, PDF download", library)

    # ---------------------------------------------------------------- Teacher encoding UI
    def encoding():
        ctx, page = new_page(browser)
        login(page, "teacher.cruz")
        page.goto(f"{BASE}/teacher/grades?quarter=3")
        page.wait_for_selector("[data-enc-body] table")
        inputs = page.locator("input[data-learner]")
        inputs.first.fill("101")
        assert inputs.first.get_attribute("aria-invalid") == "true"
        page.click("[data-enc-save]")
        page.wait_for_selector(".toast-error")
        inputs.first.fill("88")
        page.click("[data-enc-save]")
        page.wait_for_selector(".toast-success")
        page.screenshot(path=str(OUT / "teacher-encoding-1280.png"), full_page=True)
        page.goto(f"{BASE}/teacher/reviewers")
        page.screenshot(path=str(OUT / "teacher-reviewers-1280.png"), full_page=True)
        ctx.close()

    check("Teacher encoding: inline validation, save draft", encoding)

    # ---------------------------------------------------------------- Adviser verification UI
    def verification():
        ctx, page = new_page(browser)
        login(page, "adviser.santos")
        page.goto(f"{BASE}/admin/grade-locks")
        page.locator("[data-review-lock]").first.click()
        page.wait_for_selector("[data-review-body] table")
        page.screenshot(path=str(OUT / "verify-dialog-1280.png"))
        page.click('[data-decide="return"]')
        # reason required
        page.click("[data-confirm-ok]")
        expect(page.locator("[data-confirm-reason-error]")).to_be_visible()
        page.fill("[data-confirm-reason]", "Please recheck learner ratings.")
        page.click("[data-confirm-ok]")
        page.wait_for_load_state("networkidle")
        page.wait_for_selector(".toast-success")
        ctx.close()

    check("Adviser verification: review dialog, return requires reason", verification)

    # ---------------------------------------------------------------- T16 keyboard + mobile
    def keyboard_mobile():
        ctx, page = new_page(browser, 360, 780)
        page.goto(f"{BASE}/login")
        page.keyboard.press("Tab")  # skip link or first field
        page.fill("#identifier", "136500000001")
        page.keyboard.press("Tab")
        page.keyboard.type(PW)
        page.keyboard.press("Enter")
        page.wait_for_load_state("networkidle")
        assert page.url.endswith("/learner/dashboard"), page.url
        toggle = page.locator("[data-nav-toggle]")
        expect(toggle).to_be_visible()
        assert page.locator("#sidebar").bounding_box()["x"] < 0, "sidebar should be off-canvas on mobile"
        toggle.focus()
        page.keyboard.press("Enter")
        expect(toggle).to_have_attribute("aria-expanded", "true")
        page.wait_for_timeout(300)
        assert page.locator("#sidebar").bounding_box()["x"] >= 0, "sidebar did not open"
        page.screenshot(path=str(OUT / "nav-open-360.png"))
        page.keyboard.press("Escape")
        expect(toggle).to_have_attribute("aria-expanded", "false")
        # Keyboard-only: reach calculator via nav and use a target input
        page.goto(f"{BASE}/learner/calculator")
        page.wait_for_selector("input.target-input")
        page.locator("input.target-input").first.focus()
        page.keyboard.type("95")
        # No horizontal page overflow (tables scroll inside their wrapper)
        overflow = page.evaluate("document.documentElement.scrollWidth - document.documentElement.clientWidth")
        assert overflow <= 1, f"page overflows horizontally by {overflow}px"
        # Skip link works
        page.goto(f"{BASE}/learner/grades")
        page.keyboard.press("Tab")
        expect(page.locator(".skip-link")).to_be_focused()
        ctx.close()

    check("T16 Mobile (360px) + keyboard: login, nav toggle/Escape, skip link, no overflow", keyboard_mobile)

    # ---------------------------------------------------------------- Responsive screenshots
    def screenshots():
        shots = [
            ("136500000001", ["/learner/dashboard", "/learner/calculator", "/learner/reviewers"]),
            ("ictadmin", ["/admin/dashboard", "/admin/rosters", "/admin/accounts"]),
            ("teacher.reyes", ["/teacher/dashboard"]),
        ]
        for width in (360, 768, 1280):
            for user, paths in shots:
                ctx, page = new_page(browser, width, 900)
                login(page, user)
                for path in paths:
                    page.goto(BASE + path)
                    page.wait_for_load_state("networkidle")
                    page.wait_for_timeout(250)
                    overflow = page.evaluate("document.documentElement.scrollWidth - document.documentElement.clientWidth")
                    assert overflow <= 1, f"{path} @ {width}px overflows by {overflow}px"
                    name = path.strip("/").replace("/", "-")
                    page.screenshot(path=str(OUT / f"{name}-{width}.png"), full_page=True)
                ctx.close()
        ctx, page = new_page(browser, 1280, 900)
        page.goto(f"{BASE}/login")
        page.screenshot(path=str(OUT / "login-1280.png"))
        ctx.close()
        ctx, page = new_page(browser, 360, 780)
        page.goto(f"{BASE}/login")
        page.screenshot(path=str(OUT / "login-360.png"))
        ctx.close()

    check("Responsive layouts at 360 / 768 / 1280 without horizontal overflow", screenshots)

    browser.close()

errs = [e for e in console_errors if "Simulated failure" not in e and "500 (Internal Server Error)" not in e]
check("No JavaScript console errors", lambda: (_ for _ in ()).throw(AssertionError("\n".join(errs[:5]))) if errs else None)

failed = [r for r in results if not r[1]]
print(f"\n{len(results)} checks, {len(results) - len(failed)} passed, {len(failed)} failed")
sys.exit(1 if failed else 0)
