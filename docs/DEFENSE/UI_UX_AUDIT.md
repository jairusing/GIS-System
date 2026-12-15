# TulongGIS — UI/UX Audit (Civic Ledger)

- **Audit Date:** 2026-12-14
- **Target:** `http://localhost/TulongGIS/public/` (Desktop `1440×900` & Mobile `390×844`)
- **Approved Design System:** **Civic Ledger** (`#eceae5` warm paper canvas, `#e4e0d6` surface, `#1d4ed8` restrained blue accent, `0px` sharp corners, flat `1px` borders, `Host Grotesk` + `IBM Plex Mono`, minimal shadows).
- **Overall Assessment:** **Strong visual identity and zero console/network errors**, with several targeted polish items needed before Wednesday's defense.

---

## 1. Strengths (Design Decisions to Explain to Panelists)

1. **Cohesive Civic Ledger Token System ([dashboard.css](file:///c:/xampp/htdocs/TulongGIS/public/assets/css/dashboard.css)):**
   - Warm off-white paper background (`--bg: #eceae5`), recessed stone surfaces (`--surface: #e4e0d6`), high-contrast ink (`--ink: #1a1c20`), and restrained royal blue (`--accent: #1d4ed8`) create a calm, civic-record feel suited to barangay administration rather than a generic SaaS template.
2. **Typography-Led Hierarchy & Sharp Geometry:**
   - `Host Grotesk` for headings/UI and `IBM Plex Mono` for reference codes (`ACT-YYYY-NNNN`, `REG-YYYY-NNNNNNN`), dates, and ledger counts reinforce scannability without decorative clutter or drop shadows.
3. **Zero Broken Assets / Zero Console Errors:**
   - Across all 5 inspected public pages (`activities.php`, `activity-details.php`, `register.php`, `registration-status.php`, `login.php`), HTTP asset loading and JS execution produced `0` console errors and `0` failed requests.
4. **Responsive Layout Stability:**
   - At `390×844`, pages stack cleanly with no horizontal overflow or clipped buttons.
5. **Accessible Form Fundamentals:**
   - Explicit `<label for="...">` bindings, `aria-live="polite"` flash stacks, `aria-current="page"` / `aria-label="Breadcrumb"`, and crisp `2px solid var(--accent)` `:focus-visible` keyboard rings.

---

## 2. Weaknesses & Visual/Usability Findings

| Severity | Finding | Where Observed | Recommended Correction |
|---|---|---|---|
| **High (Demo Blocker)** | **0 published activities in live DB:** Guests see `0 of 0 records` on `activities.php`, `404` on `activity-details.php`, and `"No published activities are open right now"` on `register.php` (DBA synthetic activities are intentionally `completed` + `is_public = false`). | `activities.php`, `activity-details.php`, `register.php` | Before defense, create and publish 2–3 realistic Barangay Balele activities so public browsing, details, and registration are immediately demonstrable. |
| **Medium** | **Heading scale & landmark inversion:** Topbar `<h1>` (`1.x` scale) is visually smaller than `.page-intro` `<h2>` (`Community activities`, `Check your registration status`), and `<header>` is used 2–3 times per page (multiple `banner` landmarks). | `includes/topbar.php`, `activities.php`, `activity-details.php`, `register.php`, `registration-status.php` | Make `.page-title` the single `<h1>` (or adjust `topbar` to `<p>`/`<div>` when `.page-intro` owns `<h1>`) and use `<div class="page-intro">` instead of `<header>` inside `<main>`. |
| **Medium** | **Mobile drawer covers its own close button:** At `390×844`, opening `.app-sidebar` (`top: 0`) overlays the masthead `"Close navigation"` button, leaving no visible close button inside the drawer (Escape/backdrop click still work). | `includes/sidebar.php`, `public/assets/css/dashboard.css` | Add an explicit mobile-only `× Close` button at the top of `.app-sidebar` or offset the drawer below `--masthead-height`. |
| **Medium** | **Dashboard still shows `"Preview build"` demonstration data:** `public/index.php` loads fictional `sample-data.php` while every other module uses live PostgreSQL records; `login.php` masthead also shows `"Demonstration data"` instead of `"Live records"`. | `public/index.php`, `public/login.php`, `includes/topbar.php` | Wire `public/index.php` to live DB summaries (`fn_dashboard_summary()` / `ActivityService::activitySummaryCounts()`) or clearly explain prototype scope; set `$dataModeLabel = 'Live records'` on `login.php`. |
| **Low** | **Double dropdown indicator on `<select>`:** `#categoryFilter` renders both a custom `▼` indicator and the native browser chevron. | `public/activities.php`, `public/assets/css/activities.css` | Add `appearance: none;` on `.form-select` (or remove the duplicate custom pseudo-arrow). |
| **Low** | **Bootstrap `<code>` magenta clash:** Inline `<code>REG-2026-0000001</code>` renders in Bootstrap's `#d63384` pink/magenta instead of Civic Ledger's ink/surface palette. | `public/registration-status.php`, `public/assets/css/dashboard.css` | Style `code` in `dashboard.css` with `--ink`, `--surface`, `1px solid var(--line)`, and `--font-mono`. |
| **Low** | **Copy mismatch & duplicate CTA:** `register.php` shows `"Complete the short form below..."` even when no activities are open; `activities.php` shows `"Staff sign in"` 3 times (nav, footer, hero); `registration-status.php` leaves a ~170px gap between input and `Look up` button on desktop. | `public/register.php`, `public/activities.php`, `public/registration-status.php` | Hide form-instruction subtitle when `$publishedActivities === []`; drop redundant hero `"Staff sign in"` button; tighten filter bar flex alignment on `registration-status.php`. |
| **Informational** | **6 placeholder sidebar links:** `Attendance`, `Documentation`, `Residents`, `Reports`, `Audit Log`, `Settings` render with `aria-disabled="true"` and `"More sections are planned."` | `includes/sidebar.php` | Keep as honest scope indicators, and brief panelists clearly that Attendance/Reports are post-prototype enhancements. |

---

## 3. Accessibility Summary

- **Passing:** Semantic `<main id="main">`, `<nav aria-label="Primary navigation">`, `<nav aria-label="Breadcrumb">`, explicit `<label>` elements, `aria-live="polite"` flash messages, `Escape` key closes mobile drawer and restores focus, visible `2px` blue `:focus-visible` outlines.
- **Needs Attention:** Reduce duplicate `<header>` (`banner`) landmarks inside `<main>`, fix `h1`/`h2` visual scale inversion, and add a visible close control inside the mobile navigation drawer.
