# TulongGIS — Testing Log

Record of testing activities. Newest at the top.

---

## 2026-12-13 - Stage 2 authentication and authorization verification

- Environment: XAMPP Apache at `http://localhost/TulongGIS/public/`; PHP 8.2.12;
  PostgreSQL 18.6; curl and a temporary PHP built-in server for timeout testing.
- PHP lint passed for all application PHP files, including the new auth pages, helpers,
  config, and CLI bootstrap.
- Guest access:
  - `activities.php` returned 200 and rendered only the 3 published records; draft,
    postponed, cancelled, and completed records were absent.
  - Guest listing hid the create link and status filter.
  - A guest request for a draft details URL returned 404; a published details page
    returned 200 with no edit link, status actions, or management dialog.
  - Dashboard, create, and edit routes redirected to `login.php`; create preserved a
    safe `next` target.
- Authentication flow:
  - Login page rendered 200 with a 64-character CSRF token.
  - A wrong password showed the generic error.
  - Correct initial credentials redirected to `password-change.php`.
  - The new-password form rejected the forced-change state until a valid password was
    saved; success redirected to the dashboard.
  - Logout required POST + CSRF; an invalid token returned 403. Successful logout cleared
    the session and further dashboard requests redirected to sign in.
  - Re-login with the changed password redirected to the dashboard.
  - An inactive account with correct credentials was rejected.
- Session/session-cookie checks: `TULONGGIS_SESSID`; `HttpOnly`; `SameSite=Lax`;
  no `Secure` flag on plain HTTP as expected.
- Idle timeout: a temporary PHP server with `TULONGGIS_IDLE_TIMEOUT=2` redirected the
  authenticated dashboard to sign in after 4 seconds and displayed the expiry notice.
- Authorization: a temporary Coordinator account could access staff activity routes but
  `manage_staff` and `view_audit_log` were false; the Administrator returned true for all
  checked permissions. The temporary Coordinator and inactive account were deleted.
- Database state after testing: one active Administrator; no temporary staff remain.
  The initial Administrator was reset to a temporary password with mandatory first-login
  change. No activities or Stage 3 records were created.
- Post-reset smoke: the temporary password redirected to the forced-change page; that page
  showed only the account-setup navigation and sign-out action; guest activities returned
  200; protected routes redirected; direct access to `config/auth.php` returned 403.
- Final PHP lint and JavaScript syntax checks passed; sampled pages showed no PHP errors.
- Result: **Stage 2 authentication and authorization pass the planned checks.**

---

## 2026-12-12 - Stage 1 database foundation verification

- Environment: PostgreSQL 18.6; PHP 8.2.12; `pdo_pgsql` and `pgsql` enabled; XAMPP.
- Applied migrations `database/00_create_database_and_role.sql` through
  `database/05_privileges.sql` with `ON_ERROR_STOP=1`; all completed without error.
- `database/verify_stage1.sql`: passed. The transaction suite covered references,
  initial history, sessions, transitions, terminal guards, append-only tables, audit FK,
  app privileges, inactive lookups, and rollback cleanliness.
- `scripts/verify_stage1.php`: passed 34 checks:
  - Connection as `tulonggis_app` to `tulonggis`; timezone `Asia/Manila`.
  - Nine expected tables, eighteen expected triggers, initial-history index, and audit
    `RESTRICT` delete rule.
  - Four categories and six offices seeded; zero test activities/staff left behind.
  - Reference functions are `SECURITY DEFINER` with `search_path=pg_catalog`.
  - Least-privilege grants match the approved application scope.
- `php -l` passed for `config/database.php`, `includes/db.php`, and
  `scripts/verify_stage1.php`.
- Database remaining data: 4 categories, 6 offices, 0 activities, 0 staff.
- Full UI interaction regression was not rerun because no public UI files changed. HTTP smoke
  test passed (200) for the dashboard and all four activity pages.
- Security smoke test: direct HTTP requests to `config/`, `includes/`, `database/`,
  `scripts/`, `docs/`, and `backups/` returned 403 via Apache deny rules; public pages
  remained 200.
- Result: **Stage 1 database foundation passes.**

---

## 2026-12-12 - Shared shell redesign verification
- Environment: XAMPP Apache at `http://localhost/TulongGIS/public/`; PHP 8.2.12; Chrome 159
  via CDP; Impeccable 0.1.42.
- PHP lint: 19/19 application PHP files passed. `dashboard.js` and `activities.js` passed
  `node --check`.
- HTTP: dashboard, activity listing, details, create, and edit pages each returned 200.
- Shell checks at 1440x900, 1280x900, 1024x900, 992x900, 768x900, 390x844,
  plus 375, 360, and 320 narrow checks:
  - Console errors: 0; failed requests: 0.
  - Horizontal overflow: none at any tested width.
  - Masthead: 60px sticky on desktop; 52px sticky on mobile; hamburger is 44px.
  - Sidebar: 248px sticky desktop rail; 276px off-canvas mobile drawer.
  - Brand cleanup: 0 `TG` brand marks, 0 favicon links, and no wordmark inside the sidebar.
  - Navigation: 2 links, 7 placeholders, 0 `Soon` labels, 44px minimum row height, and one
    `More sections are planned.` note.
  - Active state: 2px blue left rule, blue text, transparent background.
  - Mobile drawer: backdrop visible, sidebar transform reaches 0, body scroll locked,
    `aria-expanded="true"`, and Escape returns it to closed/`aria-expanded="false"`.
  - Mobile meta: date and demo badge move into the page header, stay on one row at 390px,
    and wrap safely below 380px.
- Interaction regression checks:
  - Listing: 9 records; search "health" returned 3; completed filter returned 2; empty state
    appeared for an unmatched search; reset restored all 9.
  - Create: empty submit showed 10 errors; valid data opened a 7-row review summary.
  - Edit: title, category, participation, capacities, and live preview remained prefilled.
  - Details: published actions and preview-only confirmation dialog remained intact.
  - Dashboard: five sections and the Chart.js attendance chart still render.
- Impeccable detector:
  - Shell selectors (masthead, sidebar, nav, topbar, demo badge): 0 findings.
  - Activities: 2 findings each at desktop/mobile (cream background, eyebrow).
  - Details: 1 finding (cream background).
  - Create: 2 findings (cream background, eyebrow).
  - Edit: 4 findings (cream background, eyebrow, existing page-copy straggler, and poster-preview
    contrast in the demonstration placeholder).
  - Dashboard baseline: 71 findings at 1440 (63 undersized-ui-text, 5 tiny-text, 2 stragglers,
    1 cream background). This remains the pre-existing approved-baseline limitation, not a shell
    regression.
- Screenshots:
  - Added `dashboard-desktop-v3.png`, `dashboard-mobile-v3.png`,
    `dashboard-mobile-sidebar-v3.png`.
  - Refreshed `activities-desktop.png`, `activities-mobile.png`,
    `activity-details-desktop.png`, `activity-details-mobile.png`,
    `activity-create-desktop.png`, `activity-create-mobile.png`,
    `activity-action-dialog.png`, `activity-action-dialog-mobile.png`,
    `activity-form-preview-dialog.png`, and `activities-empty-state.png`.
- Result: shell redesign passes the planned UI and responsive checks; no functional or data
  behavior changed.

---

## 2026-12-12 - Activity Management legibility and detector audit
- Environment: XAMPP Apache at `http://localhost/TulongGIS/public/`; PHP 8.2.12; Chrome 159
  via CDP; Impeccable 0.1.42.
- Applied an activity-page legibility pass in `public/assets/css/activities.css`:
  - Functional labels and metadata raised to 11px; helper/body copy raised to 12px.
  - Search placeholder contrast increased to `#6f6c64`; draft status darkened to `#5f636a`.
  - Details prose measure reduced to 66ch; `text-wrap: pretty` applied to note/help copy.
  - Rules are scoped to activity pages, so the approved dashboard baseline is unchanged.
- Impeccable detector after the pass:
  - Activities 1440x900 and 390x844: 2 findings each (cream background, eyebrow above heading).
  - Details 1440x900 and 390x844: 1 finding each (cream background).
  - Create 1440x900 and 390x844: 2 findings each (cream background, eyebrow above heading).
  - No undersized-text, tiny-text, low-contrast, line-length, or straggler findings remain on
    activity pages. The remaining findings are intentional parts of the approved design.
  - Dashboard baseline still reports pre-existing detector findings (75 undersized-ui-text,
    5 tiny-text, 2 stragglers, 1 cream background). It was deliberately not changed because the
    dashboard is the approved visual baseline.
- Re-ran full verification:
  - PHP lint: 18/18 application PHP files passed; both JS files passed `node --check`.
  - Dashboard and all activity pages returned HTTP 200.
  - Chrome at 1440x900 and 390x844: 0 console errors, 0 failed requests, no horizontal
    overflow, and both fonts loaded.
  - Listing: 9 rows; search "health" returned 3; completed filter returned 2; empty state
    appeared for an unmatched search; reset restored all 9.
  - Create: empty submit showed 10 errors; valid data opened a 7-row review summary;
    participation "Both" revealed both capacity fields; edit prefill remained correct.
  - Details: published actions were postpone, cancel, and complete; action dialog confirmation
    remained preview-only and displayed the "Nothing was saved" notice.
  - Dashboard: five sections and the Chart.js chart still render; Activities remains the second
    navigation link and seven placeholders remain.
- Screenshots refreshed in `docs/DEVELOPMENT/screenshots/`, including both dialog captures.
- Result: the Activity Management UI passes the planned UI checks. Remaining detector findings
  are intentional approved-design choices or the untouched dashboard baseline.

---

## 2026-12-11 — Activity Management UI verification (Phase 2 preview)
- Environment: XAMPP Apache at `http://localhost/TulongGIS/public/`; PHP 8.2.12; Chrome 159
  via CDP.
- PHP lint: 18/18 application PHP files passed. `activities.js` and `dashboard.js` passed
  `node --check`.
- HTTP: dashboard, activity listing, details, create, and edit pages each returned 200.
- Chrome at 1440x900 and 390x844:
  - Console errors: 0; failed requests: 0.
  - Horizontal overflow: none on all tested pages (`scrollWidth` equals viewport).
  - Host Grotesk and IBM Plex Mono loaded.
  - Listing: 9 rows rendered; search "health" returned 3; completed filter returned 2;
    an unmatched search showed the empty state with 0 rows; reset restored all 9.
  - Form: empty submit showed 10 field errors; valid data opened a 7-row review summary;
    participation "Both" revealed both capacity fields; edit prefill restored title,
    category, participation, capacities, and live preview.
  - Details: action dialog opened; status actions were preview-only; confirmation closed
    the dialog and displayed the "Nothing was saved" notice.
  - Dashboard: five sections and the Chart.js attendance chart still render; Activities is
    the second navigation link; seven placeholders remain.
- Screenshots saved in `docs/DEVELOPMENT/screenshots/`:
  `activities-desktop.png`, `activities-mobile.png`, `activity-details-desktop.png`,
  `activity-details-mobile.png`, `activity-create-desktop.png`,
  `activity-create-mobile.png`, `activity-action-dialog.png`,
  `activity-action-dialog-mobile.png`, `activity-form-preview-dialog.png`.
- Result: preview-only Activity Management UI passes the planned UI checks; no persistence
  or backend behavior is claimed.

---

## 2026-12-11 — Dashboard UI phase completion verification (mobile readability pass)
- Approved baseline preserved at `backups/dashboard-v2-approved/`.
- PHP lint: 11/11 files passed. JS syntax: OK. Page HTTP 200.
- Chrome headless via CDP at 1440x900 and 390x844:
  - Console errors: 0; failed requests: 0.
  - Horizontal overflow: none (`documentElement.scrollWidth` 1440/390 equals viewport).
  - Mobile 390: chart x/y tick font 10px; chart height 260px; label/meta text sizes
    increased; all six chart bars rendered.
  - Desktop 1440: tick font 9px; chart height 240px; layout and sizing unchanged.
  - Fonts: Host Grotesk and IBM Plex Mono loaded.
  - Navigation: 8 placeholders, 0 placeholder links, 1 nav link (Dashboard).
- Screenshots refreshed: `dashboard-desktop-v2.png`, `dashboard-mobile-v2.png`,
  `dashboard-mobile-sidebar-v2.png`.
- Result: mobile typography and chart labels are more readable; no functional changes.

---

## 2026-12-11 — Dashboard visual redesign verification (Civic Ledger)
- Environment: XAMPP Apache at `http://localhost/TulongGIS/public/`; PHP 8.2.12.
- Backup: pre-redesign files copied to `backups/dashboard-v1/`.
- PHP lint: 11/11 files passed.
- Asset checks: page, `dashboard.css`, and `dashboard.js` each HTTP 200.
- Chrome headless via CDP at 1440x900 and 390x844:
  - Console errors: 0; failed requests: 0.
  - Horizontal overflow: none (`documentElement.scrollWidth` 1440/390 equals viewport).
  - Fonts: Host Grotesk and IBM Plex Mono loaded.
  - Chart: all six datasets rendered at both widths (bar heights > 0).
  - Off-canvas sidebar opens; backdrop, Escape, and resize close behavior retained.
  - `prefers-reduced-motion: reduce` disables the chart animation.
- Screenshots saved: `dashboard-desktop-v2.png`, `dashboard-mobile-v2.png`,
  `dashboard-mobile-sidebar-v2.png`; v1 screenshots retained for comparison.
- Note: an early mobile capture used Chrome's minimum window width and cropped the image;
  CDP emulation confirmed the page itself has no overflow.

---

## 2026-12-11 — Dashboard UI verification (first visual implementation)
- Environment: XAMPP Apache at `http://localhost/TulongGIS/public/`; PHP 8.2.12.
- PHP lint: 11/11 files passed.
- Asset checks: page HTTP 200, `dashboard.css` HTTP 200, `dashboard.js` HTTP 200.
- No PHP error strings found (Fatal / Parse / Warning / Notice / Deprecated).
- Browser: Chrome headless via Puppeteer.
  - Console errors: 0. Failed requests: 0.
  - Desktop 1440x1100: no horizontal overflow (scrollWidth 1440); chart rendered.
  - Mobile 390x844 (DPR 2, mobile/touch emulation): no horizontal overflow (scrollWidth 390).
  - Off-canvas sidebar opens correctly; Escape/backdrop close behavior wired.
  - Fonts: Host Grotesk 600/700 and IBM Plex Mono loaded.
- Visual review screenshots saved to `docs/DEVELOPMENT/screenshots/`:
  `dashboard-desktop.png`, `dashboard-mobile.png`, `dashboard-mobile-sidebar.png`.
- Issue found and fixed: mobile chart x-axis labels overlapped; added responsive tick
  rotation and increased mobile chart height. Re-verified.
- Impeccable mechanical detector: no findings.

---

## 2026-12-11 — Documentation accuracy audit
- Reviewed all 22 documentation files for consistency against approved decisions.
- Verified resolved items were removed from pending lists.
- Verified provisional items (e.g., 30-day identity-document deletion) are labeled separately
  from confirmed decisions.
- No application testing performed.

## 2026-12-11 — Initial setup
- No functional testing performed yet.
- Application files are structural scaffolding only; dashboard UI not implemented.
- Documentation files created and reviewed for consistency with approved context.

## Completed
- Dashboard UI visual review across desktop and mobile widths — Completed 2026-12-11.
- Responsive layout checks — Completed 2026-12-11.

## Planned Testing (future)
- Browser compatibility checks — Pending clarification (browser targets not defined).
- Stage 2 authentication and route-protection tests — Completed 2026-12-13.
- Activity persistence and poster upload tests — Pending implementation.
- Registration/attendance/documentation workflow tests — Pending implementation.
- DBA scale, optimization, stored-procedure, replication, failover, and recovery tests —
  Pending DBA Phases 1–3 (mandatory).
