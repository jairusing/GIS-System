# TulongGIS — Defect Register

**Date:** 2026-12-15  
**Summary:** 0 Critical · 0 High · 3 Medium (Resolved) · 4 Low (Resolved) — see `docs/QA/QA_DEFECT_REMEDIATION_REPORT.md`

| ID | Title | Severity | Module / File | Role | Status |
| :--- | :--- | :--- | :--- | :--- | :--- |
| **QA-001** | Missing login rate limiting / brute-force throttling | Medium | `includes/auth.php`, `public/login.php` | All | **RESOLVED (PASS)** |
| **QA-002** | Off-canvas sidebar peeks `39px` over content at `768x1024` | Medium | `public/assets/css/dashboard.css` | All (tablet) | **RESOLVED (PASS)** |
| **QA-003** | `fn_operational_dashboard_summary()` scans 1M synthetic rows (`607.6 ms`) | Medium | `database/22_optimize_dashboard_summary.sql` | Staff | **RESOLVED (PASS)** |
| **QA-004** | `resident_logout()` does not call `session_destroy()` or expire cookie | Low | `includes/resident-auth.php` | Resident | **RESOLVED (PASS)** |
| **QA-005** | `index.php` overview subtitle overflows horizontally at `768x1024` | Low | `public/assets/css/dashboard.css` | Staff (tablet) | **RESOLVED (PASS)** |
| **QA-006** | Stray bottom-left triangle glyph on `<select>` controls | Low | `public/assets/css/activities.css` | All | **RESOLVED (PASS)** |
| **QA-007** | Mobile drawer `"NAVIGATION"` label slightly clipped at left edge (`390x844`) | Low | `public/assets/css/dashboard.css` | All (mobile) | **RESOLVED (PASS)** |

---

### QA-001 — Missing login rate limiting / brute-force throttling (Medium)
- **Preconditions:** Unauthenticated user on `public/login.php`.
- **Steps:** Submit repeated `POST` requests with invalid passwords to `login.php` (`auth_login()` / `resident_login()`).
- **Expected:** Progressive delay or temporary lockout after repeated failures.
- **Actual:** Unlimited attempts are accepted without throttling (`Select-String` found no throttling/lockout logic in `includes/auth.php` or `includes/resident-auth.php`).
- **Relevant files:** `includes/auth.php` (`auth_login`), `includes/resident-auth.php` (`resident_login`).
- **Suggested correction:** Add session/IP-keyed failed-attempt tracking with a short cooldown after 5 consecutive failures.
- **Reproduced:** Verified by static inspection (`>1` check).

### QA-002 — Off-canvas sidebar peeks `39px` over main content at `768x1024` (Medium)
- **Preconditions:** Viewport set to `768x1024` (e.g., `activities.php`, `activity-details.php?id=4032`, `privacy-notice.php`, `reports.php`).
- **Steps:** Load page at `768x1024` with sidebar drawer closed.
- **Expected:** Sidebar completely hidden off-canvas (`x <= -276`).
- **Actual:** Sidebar (`w=275`) sits at `x=-236`, peeking `39px` into the left edge of main content.
- **Evidence:** `step_2_shot_4_activities_768x1024.png`, `step_6_shot_5_details_4032_768x1024.png`, `step_11_shot_4_privacy_768x1024.png`, `step_25_shot_10_staff_reports_768x1024.png`.
- **Suggested correction:** Set `transform: translateX(-100%)` (or `left: -280px`) on `.app-sidebar` in the tablet/mobile breakpoint in `public/assets/css/dashboard.css`.
- **Reproduced:** Yes, across 4 pages.

### QA-003 — `fn_operational_dashboard_summary()` takes `607.6 ms` per dashboard load (Medium)
- **Preconditions:** 1M+ synthetic DBA dataset loaded.
- **Steps:** Run `EXPLAIN (ANALYZE, BUFFERS) SELECT * FROM public.fn_operational_dashboard_summary()`.
- **Expected:** Sub-50 ms execution using operational-only predicates.
- **Actual:** `Execution Time: 607.649 ms` due to scanning `2,000` synthetic activities and counting `1,000,000` synthetic `registrations` for `dba_synthetic_registrations` on every request.
- **Relevant object:** `public.fn_operational_dashboard_summary()` (`database/14_dashboard_operational_summary.sql`).
- **Suggested correction:** Cache the synthetic scale-test count or compute it from `pg_stat_user_tables` / a periodic summary instead of counting 1M rows on every dashboard request.
- **Reproduced:** Yes, via `EXPLAIN (ANALYZE, BUFFERS)`.

### QA-004 — `resident_logout()` does not destroy session or expire cookie (Low)
- **Preconditions:** Authenticated resident session.
- **Steps:** Submit `POST` to `public/resident-logout.php`.
- **Expected:** Session destroyed and cookie expired (matching `auth_logout()`).
- **Actual:** `resident_logout()` (`includes/resident-auth.php:165-172`) only unsets `resident_account_id` and `resident_last_activity` and calls `session_regenerate_id(true)`.
- **Suggested correction:** Call `session_destroy()` and expire the session cookie when no staff session is active.
- **Reproduced:** Verified by code inspection.

### QA-005 — `index.php` overview subtitle overflows horizontally at `768x1024` (Low)
- **Preconditions:** Authenticated staff on `public/index.php` at `768x1024`.
- **Steps:** Inspect `Operational overview` section header.
- **Expected:** Subtitle wraps cleanly within viewport.
- **Actual:** Long uppercase subtitle (`LIVE OPERATIONAL / DEMO RECORDS · EXCLUDES 1,000,000 DBA SCALE-TEST...`) extends past right edge, causing horizontal scrollbar (`step_19_shot_4_staff_index_768x1024.png`).
- **Suggested correction:** Allow `white-space: normal` / `overflow-wrap: anywhere` on `.section-note` in tablet breakpoints.
- **Reproduced:** Observed at `768x1024`.

### QA-006 — Stray bottom-left triangle glyph on `<select>` controls (Low)
- **Preconditions:** Open `activities.php`, `registrations.php`, `reports.php`, or `audit-logs.php`.
- **Steps:** Inspect `.form-select` dropdowns.
- **Expected:** Single clean right-aligned dropdown chevron.
- **Actual:** A small black triangle renders at the bottom-left of `<select>` controls alongside the right chevron (`step_2_shot_2_activities_1440x900.png`, `step_25_shot_8_staff_reports_1440x900.png`).
- **Suggested correction:** Ensure `appearance: none` and Bootstrap `.form-select` background-position do not conflict with custom `.form-select` CSS in `public/assets/css/activities.css`.
- **Reproduced:** Yes, across 4 pages.

### QA-007 — Mobile drawer `"NAVIGATION"` label clipped on left edge at `390x844` (Low)
- **Preconditions:** Mobile viewport `390x844` on `privacy-notice.php`.
- **Steps:** Tap `Open navigation`.
- **Expected:** `"NAVIGATION"` header text has full left padding.
- **Actual:** Appears slightly clipped on the left edge (`"AVIGATION"`).
- **Suggested correction:** Check horizontal padding/margin on `.sidebar-drawer-head` in `public/assets/css/dashboard.css`.
- **Reproduced:** Observed in Phase 3 browser QA.
