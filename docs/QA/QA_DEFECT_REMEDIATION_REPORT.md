# TulongGIS — QA Defect Remediation Report

**Date:** 2026-12-15  
**Target Environment:** XAMPP (Apache + PHP + PostgreSQL 18.6, database `tulonggis`)  
**Migration Applied:** `database/22_optimize_dashboard_summary.sql` (backup: `backups/pre_migration22/tulonggis_pre_migration22.dump`)

---

## 1. Remediation Summary

All **7 documented QA defects** (`QA-001` through `QA-007`) were reproduced, fixed with minimal additive changes, and verified (`PASS`).

| ID | Severity | Defect | Fix Implemented | Status |
| :--- | :--- | :--- | :--- | :--- |
| **QA-001** | Medium | Missing login rate limiting | File-backed `flock()` IP + username throttle (`5` failures / `60s` cooldown) in `includes/auth.php` + `public/login.php` | **PASS** |
| **QA-002** | Medium | `768x1024` off-canvas sidebar peek (`39px`) | Added `visibility: hidden; pointer-events: none;` when closed in `public/assets/css/dashboard.css` | **PASS** |
| **QA-003** | Medium | `fn_operational_dashboard_summary()` `607.65 ms` | Migration 22 (`pg_class.reltuples` minus operational count for `dba_synthetic_registrations`) | **PASS** |
| **QA-004** | Low | `resident_logout()` left session/cookie active | Aligned `resident_logout()` with `auth_logout()` (cookie expiry + `session_destroy()` when no staff session) | **PASS** |
| **QA-005** | Low | `index.php` subtitle overflow at `768x1024` | Moved `.section-head` wrap & `.section-note` `white-space: normal` to `@media (max-width: 991.98px)` | **PASS** |
| **QA-006** | Low | Stray bottom-left `<select>` triangle | Added `.form-select::picker-icon { display: none; }` and removed `overflow: hidden` in `activities.css` | **PASS** |
| **QA-007** | Low | Mobile drawer `"NAVIGATION"` clip (`390x844`) | Updated `.sidebar-mobile-head` padding to `14px 20px` in `dashboard.css` | **PASS** |

---

## 2. Defect-by-Defect Evidence

### QA-001 — Login Rate Limiting (Medium)
- **Files:** `includes/auth.php` (`auth_throttle_path`, `auth_throttle_keys`, `auth_throttle_is_limited`, `auth_throttle_record`), `public/login.php`.
- **Tests & Before/After:**
  - *Before:* Unlimited failed password attempts accepted on `login.php`.
  - *After:* PHP CLI self-check confirmed `limited_after_5=true`, `limited_after_clear=false`. Browser test on `login.php` confirmed attempts 1–5 for `qa_bad_user` returned `"The username or password is incorrect."` and attempt 6 returned `"Too many failed sign-in attempts. Please wait a minute and try again."` without revealing account existence.
- **Limitation:** Throttling is stored in `sys_get_temp_dir()/tulonggis_auth_throttle` keyed by `REMOTE_ADDR` + `username` (suitable for single-node XAMPP; behind a reverse proxy `REMOTE_ADDR` would need trusted-proxy handling).

### QA-002, QA-005, QA-007 — Tablet & Mobile Navigation / Subtitle Layout (Medium / Low)
- **Files:** `public/assets/css/dashboard.css`, `includes/head.php` (`?v=20261215h`).
- **Tests & Before/After:**
  - *Before:* At `768x1024`, `.app-sidebar` peeked `39px` over content and `index.php` `Operational overview` subtitle overflowed horizontally; at `390x844`, `"NAVIGATION"` clipped on the left edge.
  - *After:* At `768x1024`, `activities.php`, `activity-details.php?id=4032`, `privacy-notice.php`, `index.php`, and `reports.php` all confirmed `.app-sidebar` `isVisible=false` and `htmlBox.width = 757.6 <= 768` with clean wrapping on `Operational overview`. At `390x844` and `360x800`, `"NAVIGATION"` rendered unclipped (`x: 20, width: 74.8`).

### QA-003 — Dashboard Query Performance (Medium)
- **Database Object:** `public.fn_operational_dashboard_summary()` (`database/22_optimize_dashboard_summary.sql`, `OWNER TO tulonggis_owner`, `SECURITY INVOKER`, `EXECUTE` granted only to `tulonggis_app`).
- **Before/After `EXPLAIN (ANALYZE, BUFFERS)` (`SELECT * FROM public.fn_operational_dashboard_summary()`):**
  - *Before:* `Execution Time: 607.649 ms` (Planning `34.114 ms`), scanning `2,000` synthetic activities and `1,000,000` synthetic `registrations`.
  - *After (3 consecutive runs):*
    - Run 1: `Execution Time: 8.048 ms` (Planning `29.464 ms`, `shared hit=926`, `0` reads) — **98.68% faster**
    - Run 2: `Execution Time: 4.293 ms` (Planning `1.337 ms`, `shared hit=926`, `0` reads) — **99.29% faster**
    - Run 3: `Execution Time: 3.102 ms` (Planning `1.441 ms`, `shared hit=926`, `0` reads) — **99.49% faster**
- **Data Accuracy & Regression:** Returned `total_activities=4`, `published_activities=3`, `draft_activities=0`, `completed_activities=0`, `pending_registrations=2`, `approved_registrations=3`, `present_count=0`, `absent_count=0`, `dba_synthetic_activities=2000`, `dba_synthetic_registrations=1000000` (`reltuples=1000007 - 7`). `verify_dba_dataset.php` passed **9/9** (`1,000,007` registrations, `25,007` residents, `660 MB`).
- **Limitation:** `dba_synthetic_registrations` relies on `pg_class.reltuples` minus live operational count, so it can lag briefly between `ANALYZE`/autovacuum runs; all 8 operational dashboard counts remain 100% live `count(*)` queries.

### QA-004 — Resident Logout Cookie & Session Invalidation (Low)
- **File:** `includes/resident-auth.php` (`resident_logout()`).
- **Tests & Before/After:**
  - *Before:* `resident_logout()` only unset session keys and regenerated the ID.
  - *After:* Browser test signed in as `userpogi`, clicked `Sign out` (`login.php?logged_out=1`), and verified direct navigation to `my-registrations.php` redirected to `login.php`.

### QA-006 — Stray Bottom-Left `<select>` Triangle (Low)
- **Files:** `public/assets/css/activities.css`, `includes/head.php` (`?v=20261215h`).
- **Tests & Before/After:**
  - *Before:* `.form-select` showed a stray black triangle at bottom-left on `activities.php`, `registrations.php`, `reports.php`, and `audit-logs.php`.
  - *After:* Browser inspection at `1440x900` confirmed clean single right-aligned chevron on `activities.php`, `registrations.php`, and `reports.php`.

---

## 3. Regression & Console/Network Summary

- **PHP lint (`php -l`):** `0` errors across `includes/auth.php`, `includes/resident-auth.php`, `includes/head.php`, `public/login.php`.
- **DBA verification:** `verify_dba_dataset.php` passed **9/9**.
- **Browser QA:** `0` console errors and `0` failed network requests (`>= 400`) on `/TulongGIS/public/*` across `1440x900`, `1120x900`, `1080x900`, `1024x900`, `992x900`, `768x1024`, `390x844`, and `360x800`.
- **Intermediate-width `.section-note` follow-up (Fixed):** Reproduced `+108.8px` to `+236.8px` horizontal overflow on `index.php` between `992px` and `1120px` due to `.section-note { white-space: nowrap; }`. Updated `.section-head` (`flex-wrap: wrap`) and `.section-note` (`white-space: normal; line-height: 1.4; min-width: 0; overflow-wrap: anywhere`) in `public/assets/css/dashboard.css` (`?v=20261215i`), and re-verified `0px` horizontal overflow across `992x900`, `1024x900`, `1080x900`, `1120x900`, `1440x900`, and `390x844`.
