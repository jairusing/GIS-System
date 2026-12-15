# TulongGIS — Duplicate Registration Prevention & Resident Verification Report

**Date:** 2026-12-15  
**Database:** `tulonggis` (PostgreSQL 18.6)  
**Migration:** `database/21_duplicate_and_verification.sql`  
**Backup:** `backups/pre_migration21/tulonggis_pre_migration21.dump`

---

## 1. Original Duplicate-Registration Root Cause

`public.registrations` previously enforced uniqueness only via `uq_registrations_active_resident_activity` on `(activity_id, resident_id) WHERE status IN ('pending', 'approved')`. Because `sp_submit_registration` resolves `resident_id` by `(lower(btrim(full_name)), normalized_contact)` and `sp_submit_resident_registration` assigned `resident_account_id` afterward, an authenticated resident submitting a different contact number or slightly different name created a second `residents` row and a second active registration for the same activity.

---

## 2. Resolution of `REG-2026-1000007`

- Cancelled `REG-2026-1000007` (`registration_id = 1143800`, `activity_id = 4033`, `resident_account_id = 1`) through `RegistrationService::decideRegistration(...)` (`sp_decide_registration`) as `admin` (`user_id = 1`).
- Retained `REG-2026-1000006` (`pending`) and `REG-2026-1000005` (`pending`).
- Verified `registration_status_history` recorded `pending -> cancelled` (`history_id = 1000040`) and `audit_logs` recorded `registration.cancelled` (`audit_id = 171`).

---

## 3. Migration 21 Summary (`database/21_duplicate_and_verification.sql`)

Applied transactionally (`--single-transaction -v ON_ERROR_STOP=1`) after creating and verifying `backups/pre_migration21/tulonggis_pre_migration21.dump`.

---

## 4. New Indexes, Columns, Procedures, and Permissions

- **Index:** `uq_registrations_active_account_activity` on `public.registrations (activity_id, resident_account_id) WHERE resident_account_id IS NOT NULL AND status IN ('pending', 'approved')`.
- **Columns on `public.resident_accounts`:**
  - `verification_status varchar(20) NOT NULL DEFAULT 'pending'` (`CHECK (verification_status IN ('pending', 'verified', 'rejected', 'suspended'))`)
  - `verified_by_user_id bigint NULL REFERENCES public.staff_users(user_id) ON DELETE RESTRICT`
  - `verified_at timestamptz NULL`
  - `verification_note varchar(500) NULL`
  - Index `idx_resident_accounts_verification_status (verification_status, created_at DESC)`
- **Procedures (`OWNER TO tulonggis_owner`, `SECURITY DEFINER`, `SET search_path = pg_catalog, public`, `REVOKE ALL FROM PUBLIC`, `GRANT EXECUTE TO tulonggis_app`):**
  - `sp_submit_resident_registration(bigint, text, text, text, integer, text, bigint)` — enforces `is_active = true` and `verification_status = 'verified'`, calls `sp_submit_registration` (which locks the parent `activities` row `FOR UPDATE`), and catches `unique_violation` on the `resident_account_id` assignment (`SQLSTATE 23505`, `'You already have an active registration for this activity.'`).
  - `sp_verify_resident_account(bigint, text, text, bigint, text)` — validates active `administrator`/`coordinator` actor against `public.staff_users`, updates `verification_status`, `verified_by_user_id`, `verified_at`, and `verification_note`, and logs `resident_account.verification_updated` to `public.audit_logs`.

---

## 5. Resident Verification Workflow

- Public signups (`resident-signup.php` -> `sp_register_resident_account`) default to `pending`.
- `pending` residents can sign in, browse public activities, and view `my-registrations.php`, but are blocked from resident-only registration in `register.php` UI, `RegistrationService::submitRegistration()`, and `sp_submit_resident_registration()`.
- `rejected` and `suspended` accounts are blocked at `resident_login()`, `resident_user()`, `RegistrationService::submitRegistration()`, and `sp_submit_resident_registration()`.
- Authorized Coordinators and Administrators can verify, reject, or suspend accounts with optional notes in `public/residents.php` (`Resident portal verification`), with recent transitions displayed under `Recent verification activity`.
- No government ID or barangay clearance upload was added; verification is designed for in-person Barangay Balele office review.

---

## 6. Existing-Account Migration Policy

- `userpogi` (`resident_account_id = 1`, `is_demo = true`) retained `verified` status with a documented demonstration note.
- `demosignup01` (`resident_account_id = 2`, `is_demo = false`) remained `pending` for manual staff verification.
- `is_active` was not modified on any existing account.

---

## 7. Modified PHP and UI Files

- `includes/resident-auth.php` (`verification_status` lookup, `resident_is_verified()`, `rejected`/`suspended` enforcement in `resident_login()` and `resident_user()`)
- `includes/registration-service.php` (server-side verified-account enforcement and friendly `23505` conflict message)
- `includes/resident-repository.php` & `includes/resident-service.php` (`listResidentPortalAccounts()`, `listVerificationAuditLogs()`, `verifyResidentAccount()`)
- `includes/sections/recent-activity.php` (`resident_account.verification_updated` timeline formatting)
- `public/register.php` (pending verification notice panel for non-verified residents)
- `public/my-registrations.php` (verification status indicator and pending banner)
- `public/residents.php` (`Resident portal verification` table, POST handler, and `Recent verification activity` table)

---

## 8. Functional Test Results

| Category | Result | Evidence |
| :--- | :--- | :--- |
| **Duplicate Prevention (8 sequential scenarios, rolled back)** | **PASS** | Blocked: same account + same/different contact + slightly different name (`RegistrationConflictException: You already have an active registration for this activity.`), guest + resident same identity (`RegistrationConflictException`). Allowed: same account on different activity (`4034`), two guests with different contacts, cancelled then re-registered (`4034`), and walk-in (`4034`). |
| **Verification Workflow & Enforcement (rolled back)** | **PASS** | New signup defaults to `pending`; pending login allowed; pending registration blocked (`RegistrationAuthorizationException`); Coordinator verify & Administrator reject/suspend work and log `3` audit entries; rejected/suspended blocked from both login and registration; unauthorized actor rejected at both `ResidentService` and `sp_verify_resident_account`; guest registration allowed; `0` leftover rows (`cleanup_leftover=0`). |

---

## 9. Concurrency Test Results

| Check | Result | Evidence |
| :--- | :--- | :--- |
| **Two-connection PHP/PDO concurrency test** | **PASS** | Two separate CLI PHP processes connected to separate PostgreSQL backends (`pid=25352` and `pid=10844`) targeting `activity_id = 4034` for `resident_account_id = 1`. Worker 1 acquired the `activities` `FOR UPDATE` lock (`dt=0.047s`) and held it for `1.2s`; Worker 2 blocked on PostgreSQL row locking (`wait_s=1.071s`) until Worker 1 rolled back (`0` leftover rows). |

---

## 10. DBA & Lint Regression Results

| Check | Result | Evidence |
| :--- | :--- | :--- |
| **`scripts/verify_dba_dataset.php`** | **PASS** | `9/9` checks passed (`1,000,007` registrations, `25,007` residents, `2,004` activities, `1,000,013` status history rows, `660 MB`, `0` duplicate active registrations, `0` capacity overruns). |
| **Preserved operational records** | **PASS** | `REG-2026-1000005` (`pending`), `REG-2026-1000006` (`pending`), `REG-2026-1000007` (`cancelled`). |
| **PHP lint (`php -l`)** | **PASS** | `0` syntax errors across all 8 modified PHP files. |
| **Apache/PHP error log** | **PASS** | `0` new errors in `C:\xampp\apache\logs\error.log`. |

---

## 11. Security & Least-Privilege Test Results

| Check | Result | Evidence |
| :--- | :--- | :--- |
| **`tulonggis_app` table privileges** | **PASS** | `resident_accounts`, `registrations`, and `audit_logs` all have `SELECT = true`, `INSERT/UPDATE/DELETE = false`. |
| **Procedure metadata & grants** | **PASS** | `sp_submit_resident_registration` and `sp_verify_resident_account` are `SECURITY DEFINER`, `search_path = pg_catalog, public`, owned by `tulonggis_owner`, `PUBLIC` `EXECUTE = false`, `tulonggis_app` `EXECUTE = true`. |

---

## 12. Desktop (`1440x900`) & Mobile (`390x844`) Browser QA Results

| Workflow | Result | Evidence |
| :--- | :--- | :--- |
| **Public & Guest (`activities.php`, `resident-signup.php`, `register.php?id=4032`)** | **PASS** | HTTP `200`; `0` horizontal overflow on `390x844` (`380px` width). |
| **Verified Resident & Duplicate Block (`userpogi`)** | **PASS** | `my-registrations.php` shows `Verified account` and `REG-2026-1000005`/`1000006` (`Pending`) + `1000007` (`Cancelled`); `register.php?id=4033` blocked duplicate submission with `"You already have an active registration for this activity."`; `residents.php` redirected to `my-registrations.php`. |
| **Coordinator & Administrator (`adminpogi`, `admin`)** | **PASS** | Correct dashboard titles (`Coordinator Dashboard - TulongGIS`, `Administrator Dashboard - TulongGIS`); `residents.php` displays `Resident portal verification` (`userpogi` `Verified`, `demosignup01` `Pending`) cleanly on desktop and mobile (`380px` width). Live browser actions tested on `userpogi`: `adminpogi` rejected `userpogi` (confirmed `REJECTED` badge, `Recent verification activity` audit row, and `login.php` blocking `userpogi`), then `admin` restored `userpogi` to `Verified` (confirmed flash banner, `Rejected → Verified` audit row, and restored `userpogi` login to `my-registrations.php`). |
| **Pending Resident Browser View** | **NOT TESTED** | `demosignup01`'s password is unknown and no persistent test account was created; pending-resident blocking was verified via backend/service tests. |
| **Console & Network Errors** | **PASS** | `0` browser console errors and `0` unexpected HTTP `>= 400` responses. |

---

## 13. Known Limitations & Deferred Improvements

- Live browser rendering of the `pending` resident banner on `my-registrations.php` and `register.php` was not run because `demosignup01`'s password is not stored and no persistent test account was created.
- On `register.php`, the custom `▼` indicator on the long Activity `<select>` wraps onto a second line in narrow/long option labels (pre-existing minor CSS polish item).
- Future optional identity-document upload support, if ever added, must enforce purpose-specific collection, storage outside `public/`, staff-only authenticated download endpoints, and defined retention/deletion policies.
