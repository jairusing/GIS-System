# TulongGIS — Web Development Audit

- **Audit Date:** 2026-12-14
- **Stack:** PHP 8.x (XAMPP/Apache), PostgreSQL 18.6 (`libpq 11.4` in `pdo_pgsql`), PDO, Bootstrap 5.3.3, Vanilla JS.
- **Overall Assessment:** **Clean, secure modular monolith** with strong separation of concerns, strict server-side validation, zero direct SQL CUD statements, and verified HTTP access controls. Several targeted improvements are recommended before defense.

---

## 1. Architecture & Code Organization

- **Modular Plain-PHP Monolith:**
  - `public/` — thin HTTP entry points (`index.php`, `activities.php`, `activity-create.php`, `activity-edit.php`, `activity-details.php`, `register.php`, `registration-status.php`, `registrations.php`, `login.php`, `logout.php`, `password-change.php`).
  - `includes/` — domain services (`activity-service.php`, `registration-service.php`), data repositories (`activity-repository.php`, `registration-repository.php`), authentication (`auth.php`), DB connection (`db.php`), and shared UI partials (`head.php`, `masthead.php`, `sidebar.php`, `topbar.php`, `footer.php`).
  - `config/` — environment/app configuration (`database.php`, `auth.php`).
  - `database/` — versioned SQL migrations (`00` through `13`).
- **Database Integration ([db.php](file:///c:/xampp/htdocs/TulongGIS/includes/db.php)):**
  - Singleton `PDO` connection with `ATTR_ERRMODE => ERRMODE_EXCEPTION`, `ATTR_DEFAULT_FETCH_MODE => FETCH_ASSOC`, `ATTR_EMULATE_PREPARES => false` (native PostgreSQL prepared statements), and `SET TIME ZONE 'Asia/Manila'`.

---

## 2. Security Verification (Observed in Code & Live HTTP)

| Control | Implementation Status | Evidence |
|---|---|---|
| **SQL Injection Prevention** | **Verified** | All queries in `auth.php`, `activity-repository.php`, and `registration-repository.php` use `PDO::prepare()` with bound parameters and `ATTR_EMULATE_PREPARES => false`. |
| **Stored-Procedure-Only CUD** | **Verified** | Zero direct `INSERT`, `UPDATE`, or `DELETE` statements exist in `includes/` or `public/`. All writes route through `sp_create_activity`, `sp_update_activity`, `sp_change_activity_status`, `sp_record_staff_login`, `sp_change_staff_password`, `sp_write_audit_log`, `sp_submit_registration`, and `sp_decide_registration`. |
| **Least-Privilege DB Role** | **Verified** | App connects as `tulonggis_app`, which lacks direct CUD permissions on protected tables and executes only granted functions/procedures. |
| **CSRF Protection** | **Verified** | `auth_csrf_token()` (`random_bytes(32)`) + `hash_equals()` in `auth_verify_csrf()` enforced on all state-changing `POST` forms (`login.php`, `logout.php`, `password-change.php`, `register.php`, `registrations.php`, `activity-create.php`, `activity-edit.php`, `activity-details.php`). |
| **Session Security** | **Verified** | `session_name('TULONGGIS_SESSID')`, `httponly = true`, `samesite = Lax`, `use_strict_mode = 1`, `use_only_cookies = 1`, idle timeout (`1800s`), `session_regenerate_id(true)` on auth changes. |
| **Role-Based Authorization** | **Verified** | `auth_require_staff()` + `auth_user_can($user, ...)` enforced server-side (`administrator` vs `coordinator`, plus active-account check). |
| **Config & Backup Protection** | **Verified (Live HTTP)** | `config/database.php`, `includes/db.php`, `database/01_tables.sql`, `backups/`, and `backups/pre_performance/tulonggis_pre_performance.dump` all returned **HTTP `403 Forbidden`** via `.htaccess` (`Require all denied`). |
| **XSS Prevention** | **Verified** | Consistent `e()` (`htmlspecialchars(..., ENT_QUOTES, 'UTF-8')`) output escaping across templates. |
| **Error Logging** | **Verified** | Caught `Throwable` exceptions log via `error_log(...)` and display generic user-safe messages instead of raw SQL/stack traces. |
| **File Uploads** | **N/A (Excluded)** | Poster/document uploads are intentionally excluded from the prototype, avoiding public file-upload attack surface. |

---

## 3. Workflows & Query Efficiency

- **Pagination & 1M-Row Scale:**
  - `public/registrations.php` uses `fn_list_registrations()`, `fn_count_registrations()`, and `fn_activity_filter_options(100)` (`25` rows/page), avoiding full-table scans or PHP memory exhaustion on the `1,000,003`-row `registrations` table.
  - `public/activities.php` paginates staff listings (`25` rows/page) via `listActivitiesPage()` and `countActivities()`.
- **Duplicate & Capacity Enforcement:**
  - `RegistrationService::submitRegistration()` validates name, contact (≥ 7 digits), optional purok/age, and role (`attendee`/`volunteer`), then delegates to `sp_submit_registration`, which enforces duplicate prevention (`SQLSTATE 23505` → `RegistrationConflictException`), activity status, deadline, and capacity atomically in PostgreSQL.

---

## 4. Remaining Issues & Recommendations (Ranked by Priority)

1. **[High] `public/index.php` still uses fictional `sample-data.php`:**
   - The Coordinator Dashboard displays hardcoded demonstration numbers (`Preview build`) instead of live PostgreSQL metrics (`fn_dashboard_summary()` already exists in `RegistrationRepository::dashboardSummary()`).
2. **[Medium] `config/auth.php` `allowed_next_pages` omits `registrations.php` and `password-change.php`:**
   - Unauthenticated staff following a link to `registrations.php` are redirected to `index.php` after login instead of returning to `registrations.php`.
3. **[Medium] PHP session lock held across DB queries (`session_write_close()`):**
   - Read-only pages (`activities.php`, `registrations.php`, `activity-details.php`) keep the PHP session file locked until script completion; releasing the lock after reading auth/flashes prevents concurrent tab requests from serializing.
4. **[Medium — Phase 3 Readiness] `includes/db.php` omits `target_session_attrs`:**
   - Before Phase 3 failover testing, `includes/db.php` must append `;target_session_attrs=%s` to the PDO DSN so `libpq 11.4` routes writes only to the writable Primary after `pg_promote()`.
5. **[Low] Minor `e()` redeclaration in `public/index.php`:**
   - `public/index.php` defines `function e()` before requiring `includes/head.php` (harmless because `head.php` wraps `e()` in `if (!function_exists('e'))`, but redundant).

---

## 5. Testing Scope & Honest Gaps

- **Executed & Verified:**
  - Live HTTP access-control checks (`403` on `config/`, `includes/`, `database/`, `backups/`).
  - Live browser audit (`1440×900` & `390×844`) on `activities.php`, `activity-details.php`, `register.php`, `registration-status.php` (`REG-2026-9999999` not-found path), and `login.php` (`0` console/JS errors, `0` failed assets).
- **Not Executed in This Audit (Honest Gaps):**
  - **Public registration submission (`POST register.php`):** Blocked by `0` published activities in the live DB and the rule against creating permanent test records without approval.
  - **Authenticated Coordinator & Admin workflows (`index.php`, `activity-create.php`, `activity-edit.php`, `registrations.php` approval/rejection, `password-change.php`):** Not tested live in this session because no staff credentials were provided and `staff_users` was not modified.
