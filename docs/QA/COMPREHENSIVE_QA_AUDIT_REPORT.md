# TulongGIS — Comprehensive Quality Assurance Audit Report

**Date:** 2026-12-15  
**Target Environment:** XAMPP (Apache + PHP 8.x + PostgreSQL 18.6, database `tulonggis`)  
**Audit Scope:** Full read-only QA audit (Reconnaissance, Functional, Role Authorization, Security, DB Integrity/Performance, UI/UX, Responsive across 6 viewports)  
**Overall Assessment:** **READY FOR PROTOTYPE DEMONSTRATION** *(All 7 QA defects resolved and verified; see `docs/QA/QA_DEFECT_REMEDIATION_REPORT.md`.)*

---

## 1. Executive Summary

An independent, read-only QA audit of TulongGIS found **0 Critical** and **0 High** defects, **3 Medium** defects (missing login rate limiting, `768x1024` off-canvas sidebar peek/overlap, and `~608 ms` `fn_operational_dashboard_summary()` 1M-row synthetic count on every dashboard load), and **4 Low** defects (`resident_logout()` session cookie/destroy inconsistency, `768x1024` `index.php` subtitle horizontal overflow, stray bottom-left `<select>` triangle glyph, and `390x844` drawer `"NAVIGATION"` edge clip).

All core workflows (unified login, resident signup + privacy consent, guest/resident registration, duplicate-account prevention, staff verification, registration decisions, attendance, reports/CSV export, audit logs, and DBA 1M-row scale checks) are functionally reliable and enforce server-side authorization and least-privilege PostgreSQL permissions.

---

## 2. Application Scope & Accounts Tested

- **Public pages (`public/`):** `activities.php`, `activity-details.php`, `login.php`, `resident-login.php` (redirect), `resident-signup.php`, `register.php`, `registration-status.php`, `privacy-notice.php`.
- **Resident-only pages:** `my-registrations.php`, `resident-logout.php`.
- **Staff pages (`coordinator` + `administrator`):** `index.php`, `activity-create.php`, `activity-edit.php`, `registrations.php`, `attendance.php`, `reports.php`, `residents.php`, `password-change.php`, `logout.php`.
- **Administrator-only pages:** `audit-logs.php`.
- **Test accounts used:** `admin` (`administrator`), `adminpogi` (`coordinator`), `userpogi` (`resident`, `is_demo = true`, `verified`), plus rolled-back transactional test accounts (`verify_flow_u1`) and guest sessions.

---

## 3. Summary by Audit Area

- **Functional Testing (Phase 2):** Core flows pass. Unified login routes all roles accurately; guest/resident/walk-in registration, duplicate prevention (`uq_registrations_active_account_activity` + `uq_registrations_active_resident_activity`), pending/rejected/suspended verification enforcement, and CSV export (`ReportService::sanitizeCsvCell`) work as designed. *(Not tested live in browser: inactive `is_active = false` accounts and `activity-create`/`activity-edit` poster upload—poster upload is intentionally excluded from the prototype.)*
- **Role-Based Authorization (Phase 3):** Enforced server-side on every endpoint. Guests receive redirects or `404` on non-published activities (`id=29`); Residents are denied staff/admin pages; Coordinators are denied `audit-logs.php` (`HTTP 403`) while accessing operational pages (`HTTP 200`); Administrators access all pages including `audit-logs.php` (`HTTP 200`).
- **Security (Phase 4):** Zero SQLi, zero DOM `innerHTML` XSS sinks, 11/11 POST handlers protected by `auth_verify_csrf()`, `tulonggis_app` has `INSERT=0, UPDATE=0, DELETE=0` on all 16 `public` tables, and `0` `SECURITY DEFINER` routines lack `search_path`. **Gap:** No login rate limiting/throttling (`QA-001`) and `resident_logout()` does not call `session_destroy()` (`QA-004`).
- **Database Integrity & Performance (Phase 5):** `scripts/verify_dba_dataset.php` passed `9/9` (`1,000,007` registrations, `25,007` residents, `2,004` activities, `660 MB`). `op_pending` (`1.07 ms`), `op_residents` (`11.16 ms`), `reg_list_p1` (`2.82 ms`), and `reg_lookup` (`0.29 ms`) are fast; `fn_operational_dashboard_summary()` takes `607.65 ms` due to counting `1,000,000` synthetic rows on every request (`QA-003`).
- **UI/UX & Responsive (Phases 6–7):** Tested across `1920x1080`, `1440x900`, `1024x768`, `768x1024`, `390x844`, and `360x800`. Impeccable `detect` returned `[]` (`0` mechanical errors), `0` browser console errors, and `0` unexpected HTTP `>= 400` responses. Tablet `768x1024` has a `39px` sidebar peek (`QA-002`) and `index.php` subtitle overflow (`QA-005`), and `.form-select` shows a stray triangle (`QA-006`).

---

## 4. Recommended Next Steps

1. **Before demonstration (optional polish):** Fix `QA-002` (`768x1024` sidebar off-canvas transform/width) and `QA-005` (`index.php` subtitle wrapping), and `QA-006` (`.form-select` appearance/chevron).
2. **After demonstration (hardening):** Add session/IP-based login throttling (`QA-001`), align `resident_logout()` with `auth_logout()` (`QA-004`), and cache or omit the static 1M-row `dba_synthetic_registrations` count from `fn_operational_dashboard_summary()` (`QA-003`).
