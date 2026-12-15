# TulongGIS — Privacy Notice and Consent Implementation Report

**Date:** 2026-12-15  
**Feature:** Privacy Notice & Consent (`Notice v1.0`)  
**Database:** `tulonggis` (PostgreSQL 18.6)  
**Design System:** Civic Ledger (preserved)

---

## 1. Design & Architecture

- **Public Privacy Notice (`public/privacy-notice.php`):**
  - Accessible without authentication (`Notice v1.0`, linked in `includes/sidebar.php` under Public navigation and beside consent checkboxes).
  - Explains collected fields, coordination purpose, staff/resident access boundaries, prototype retention (retained as needed for barangay activity coordination, participation history, and audit accountability), and in-person correction/concern channels without inventing legal compliance claims, fixed day/year retention periods, or external contact details.
- **Database Schema & Procedure (`database/20_privacy_consent_records.sql`):**
  - Append-only `public.privacy_consents` table (`consent_id`, `resident_account_id`, `registration_id`, `consent_context`, `notice_version`, `consented_at`), owned by `tulonggis_owner`, with `REVOKE ALL` from `PUBLIC` and `tulonggis_app`.
  - `public.sp_record_privacy_consent(text, text, bigint, bigint)` (`SECURITY DEFINER`, `SET search_path = pg_catalog, public`, `OWNER TO tulonggis_owner`, `EXECUTE` granted only to `tulonggis_app`).
  - Enforces server-controlled `TULONGGIS_PRIVACY_NOTICE_VERSION = '1.0'`, validates `consent_context`, verifies target existence/ownership, rejects walk-in registrations, and always generates `consented_at = now()`.
- **Atomic Transactions & Existing Records:**
  - `resident_signup()` (`includes/resident-auth.php`) and `RegistrationService::submitRegistration()` (`includes/registration-service.php`, when `!$isWalkIn`) wrap account/registration creation and `sp_record_privacy_consent(...)` inside one PDO transaction so any consent failure rolls back the creation.
  - Staff walk-in encoding (`$isWalkInMode`) does not require or record resident self-consent.
  - Existing `resident_accounts` and `1,000,005` `registrations` remain untouched with no backfilled consent rows (`n_live_tup = 0` prior to user submissions).

---

## 2. Affected Files

- `database/20_privacy_consent_records.sql` (new)
- `includes/auth.php` (added `TULONGGIS_PRIVACY_NOTICE_VERSION = '1.0'`)
- `includes/resident-auth.php` (required consent + atomic transaction with `sp_record_privacy_consent`)
- `includes/registration-repository.php` (added `recordPrivacyConsent()`)
- `includes/registration-service.php` (stored `private PDO $pdo`, required consent for non-walk-in submissions, atomic transaction)
- `includes/sidebar.php` (added `Privacy notice` link under Public nav)
- `public/privacy-notice.php` (new public Privacy Notice page)
- `public/resident-signup.php` (unchecked required `privacy_consent` checkbox + styled Privacy Notice link)
- `public/register.php` (unchecked required `privacy_consent` checkbox + styled Privacy Notice link when `!$isWalkInMode`)

---

## 3. Phase 3 Verification Results

| Scenario | Result | Evidence |
| :--- | :--- | :--- |
| **1. Public Privacy Notice** | **PASS** | `privacy-notice.php` returned HTTP `200` unauthenticated at `1440x900` and `390x844`; zero mobile horizontal overflow (`380px` inside `390px`); mobile drawer and `Activities` breadcrumb work; `0` console/HTTP `>= 400` errors. |
| **2. Resident Signup** | **PASS** | Missing consent rejected in browser (`Please confirm that you have read and agree to the Privacy Notice.`) and PHP (`ok=false`). Valid signup inside rolled-back transaction succeeded (`ok=true`, `id=3`, `sp_record_privacy_consent` succeeded); `0` accounts left after rollback. |
| **3. Guest Registration** | **PASS** | Missing consent rejected (`RegistrationValidationException` and browser alert). After `private PDO $pdo` fix in `RegistrationService::__construct`, valid guest submission inside rolled-back transaction succeeded (`ref=REG-2026-1000006`, `id=1143795`, `walk_in=false`); `0` rows left after rollback. |
| **4. Resident Registration & Ownership** | **PASS** | Missing consent rejected (`RegistrationValidationException`). Valid submission for `residentAccountId = 1` inside rolled-back transaction succeeded (`id=1143796`); substituting `resident_account_id = 999999` rejected (`Resident registration consent does not match registration ownership.`); `0` rows left after rollback. |
| **5. Staff Walk-in Registration** | **PASS** | `Privacy consent` section not rendered on `register.php?id=4032&walk_in=1`; PHP walk-in submission succeeded without consent (`walk_in=true`); `sp_record_privacy_consent` rejected walk-in target (`Walk-in registrations do not record self-service resident consent.`). |
| **6. Transaction Rollback** | **PASS** | Simulated consent failure (`v_version = '9.9'`) rolled back both `resident_signup` (`count_after=0` in `resident_accounts`) and `guest_registration` (`count_after=0` in `registrations`). |
| **7. Security & Privileges** | **PASS** | Direct `SELECT 1 FROM public.privacy_consents` denied (`SQLSTATE 42501`); invalid context and version `'2.0'` rejected; `sp_record_privacy_consent` executable only by `tulonggis_app` (revoked from `PUBLIC`); `SECURITY DEFINER` with `search_path = pg_catalog, public`. |
| **8. Regression & UI Polish** | **PASS** | `php -l` passed on all modified files; `verify_dba_dataset.php` passed `9/9` (`1,000,005` registrations, `660 MB`); `REG-2026-1000005` remains `pending`; `0` new Apache/PHP errors; Privacy Notice links on `resident-signup.php` and `register.php` render in `--accent` blue with underline on desktop (`1440x900`) and mobile (`390x844`). |

---

## 4. Remaining Limitations

- This is a BSIT prototype feature and does not claim formal legal compliance.
- Existing `resident_accounts` and `registrations` created prior to Migration 20 have no backfilled consent records; existing accounts record consent the next time they submit a registration on `register.php`.
- `tulonggis_app` has no direct `SELECT` privilege on `public.privacy_consents`, so staff/admin UI does not currently include a consent-record viewer.
