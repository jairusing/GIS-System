# TulongGIS — Demo Resident Account Test Report

- **Date:** 2026-12-15
- **Demo Account:** `userpogi` (`resident_account_id = 1`, `is_demo = true`, `is_active = true`)
- **Database State:** `1,000,004` registrations (`1,000,004` unlinked, `0` linked), `2,004` activities, `1,000,009` status-history rows.

---

## 1. Implementation Summary

- **Database ([15_demo_resident_account.sql](file:///c:/xampp/htdocs/TulongGIS/database/15_demo_resident_account.sql)):**
  - Created `public.resident_accounts` (isolated from `public.staff_users`), owned by `tulonggis_owner`, `SELECT`-only for `tulonggis_app`.
  - Added nullable `registrations.resident_account_id` + partial index `idx_registrations_resident_account` (`WHERE resident_account_id IS NOT NULL`), leaving all `1,000,004` pre-existing registrations `NULL`.
  - Added least-privilege routines (`EXECUTE` only for `tulonggis_app`): `sp_create_demo_resident_account`, `sp_record_resident_login`, `sp_submit_resident_registration`, and `fn_list_resident_account_registrations`.
- **Application & UI:**
  - [resident-auth.php](file:///c:/xampp/htdocs/TulongGIS/includes/resident-auth.php) uses `$_SESSION['resident_account_id']` (strictly isolated from `$_SESSION['auth_user_id']`).
  - [resident-login.php](file:///c:/xampp/htdocs/TulongGIS/public/resident-login.php), [resident-logout.php](file:///c:/xampp/htdocs/TulongGIS/public/resident-logout.php), [my-registrations.php](file:///c:/xampp/htdocs/TulongGIS/public/my-registrations.php), and [create_demo_resident.php](file:///c:/xampp/htdocs/TulongGIS/scripts/create_demo_resident.php) (secure masked terminal prompt, `password_hash(..., PASSWORD_DEFAULT)`).
  - Updated [index.php](file:///c:/xampp/htdocs/TulongGIS/public/index.php) so unauthenticated visitors and residents reaching `/TulongGIS/public/` are routed to [activities.php](file:///c:/xampp/htdocs/TulongGIS/public/activities.php).

---

## 2. Browser & Security Test Results

| Category | Test Case | Result | Observed Evidence |
|---|---|---|---|
| **A. Resident Account** | `resident-login.php` valid sign-in (`userpogi`) | **PASS** | Redirected to `my-registrations.php` (`HTTP 200`); sidebar shows `Demo Resident (userpogi)`. |
| | `resident-login.php` invalid password | **PASS** | Blocked on `resident-login.php` with `"The username or password is incorrect."` |
| | `my-registrations.php` empty state | **PASS** | Displays `0 records`, `"No registrations yet"` (none of the `1,000,004` existing rows exposed). |
| | Session persistence across reload | **PASS** | Reloading `my-registrations.php` preserved `userpogi` session (`HTTP 200`). |
| | `resident-logout.php` & logged-out guard | **PASS** | `Sign out` redirected to `resident-login.php?logged_out=1`; revisiting `my-registrations.php` redirected to `resident-login.php`. |
| **B. Resident/Staff Isolation** | `index.php` while logged in as `userpogi` | **PASS** | Redirected to `activities.php` (public/resident view, no staff dashboard). |
| | `activities.php` while logged in as `userpogi` | **PASS** | Public/resident view (`3 of 3 records`, no `Create activity` or synthetic/draft rows). |
| | `registrations.php` while logged in as `userpogi` | **PASS** | Redirected to `login.php?next=registrations.php`. |
| | `attendance.php` while logged in as `userpogi` | **PASS** | Redirected to `login.php?next=attendance.php`. |
| | `reports.php` while logged in as `userpogi` | **PASS** | Redirected to `login.php?next=reports.php`. |
| | `password-change.php` while logged in as `userpogi` | **PASS** | Redirected to `login.php?next=password-change.php`. |
| **C. Guest Functionality** | `GET /TulongGIS/public/` as guest | **PASS** | Redirected to `activities.php` (`3 of 3 records`, guest sidebar). |
| | Activity details & registration form as guest | **PASS** | `activity-details.php?id=4032` shows `Register now`; `register.php?id=4032` opens guest form without login (not submitted). |
| **D. Staff Compatibility** | Coordinator (`adminpogi`) dashboard & sign-out | **PASS (Earlier Pass)** | Verified in prior authenticated browser passes (`index.php`, `activities.php`, `registrations.php`, `attendance.php`, `reports.php`, `Sign out` → `login.php?logged_out=1`). |
| **E. Responsive & Console** | `resident-login.php` & `my-registrations.php` (`1440×900` & `390×844`) | **PASS** | `0` horizontal overflow (`380px` width at `390×844`), `0` console errors, `0` failed requests. |
| **DB & Lint** | `php -l` (14 files) & `verify_dba_dataset.php` | **PASS** | `0` lint errors; `9/9` DBA checks passed (`1,000,004` registrations intact). |

---

## 3. Honest Verification Boundaries

- **Live resident-linked registration submission (`sp_submit_resident_registration`):** Not submitted in the browser during this stage per your no-mutation instruction; verified via SQL definition, PHP lint, and `RegistrationService` inspection.
- **Staff re-login after resident logout:** `adminpogi` staff dashboard and `Sign out` were verified earlier in the session, and `auth_login()` clears resident session keys in code, though `adminpogi` was not re-authenticated in the browser after the `userpogi` pass.
