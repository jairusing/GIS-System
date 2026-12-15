# TulongGIS — Security Assessment

**Date:** 2026-12-15  
**Scope:** Authentication, Session Management, Authorization/IDOR, Input/Injection, Database Security, File Access

---

## 1. Security Controls Verified

- **CSRF Protection:** All 11 `POST` handlers (`activity-create.php`, `activity-edit.php`, `activity-details.php`, `attendance.php`, `login.php`, `logout.php`, `password-change.php`, `register.php`, `registrations.php`, `resident-logout.php`, `resident-signup.php`, `residents.php`) call `auth_verify_csrf()`.
- **SQL Injection:** Repository and service layers use PDO prepared statements (`bindValue` / parameter arrays) and PostgreSQL stored procedures/functions.
- **XSS & DOM Injection:** Output uses `e()` (`htmlspecialchars(..., ENT_QUOTES, 'UTF-8')`); `public/assets/js/*.js` contains zero `innerHTML`, `outerHTML`, `insertAdjacentHTML`, or `eval()` calls.
- **CSV Formula Injection:** `ReportService::sanitizeCsvCell()` prefixes leading `=`, `+`, `-`, `@`, `\t`, `\r` with `'`.
- **Session & Cookie Attributes (`includes/auth.php`):** `httponly = true`, `samesite = Lax`, `use_strict_mode = 1`, `use_only_cookies = 1`, `session_regenerate_id(true)` on login, and cross-session isolation (`auth_user_id` vs `resident_account_id`).
- **Role-Based Authorization & IDOR:**
  - Guests cannot view non-published activities (`activity-details.php?id=29` returns `404`).
  - Residents cannot access `index.php`, `residents.php`, `registrations.php`, `attendance.php`, `reports.php`, or `audit-logs.php`.
  - Coordinators receive `HTTP 403` on `audit-logs.php`.
  - `sp_record_privacy_consent` and `sp_verify_resident_account` validate ownership/actor identity server-side.
- **Database Least Privilege (`tulonggis_app`):**
  - Direct `INSERT`, `UPDATE`, `DELETE` = `false` across all 16 `public` tables (`SELECT = false` on `privacy_consents`, `activity_reference_counters`, `registration_reference_counters`).
  - `0` `SECURITY DEFINER` routines in `public` lack a fixed `search_path`.
- **File & Directory Protection:** `config/`, `includes/`, `database/`, `scripts/`, and `backups/` are blocked by `.htaccess` (confirmed by Apache `AH01630` entries when probed). No file upload mechanism is exposed.

---

## 2. Unresolved Security Risks

1. **Medium (`QA-001`) — No login rate limiting:** Neither `auth_login()` nor `resident_login()` throttles repeated failed login attempts.
2. **Low (`QA-004`) — `resident_logout()` session cleanup:** Does not call `session_destroy()` or expire the session cookie on resident logout.
3. **Informational — `staff_users` / `resident_accounts` `SELECT`:** `tulonggis_app` holds `SELECT` on `staff_users` and `resident_accounts` for authentication/directory lookups; password hashes are never rendered in UI or audit logs.
