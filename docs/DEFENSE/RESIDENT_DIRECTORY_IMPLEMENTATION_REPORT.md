# TulongGIS — Resident Directory Implementation & Verification Report

**Date:** 2026-12-15  
**Module:** Resident Directory (`public/residents.php`, `includes/resident-repository.php`, `includes/resident-service.php`, `database/19_resident_directory_procedures.sql`)  
**Database:** `tulonggis` (PostgreSQL 18.6)  
**Design System:** Civic Ledger (preserved)

---

## 1. Implemented Components

- **Database Migration (`database/19_resident_directory_procedures.sql`):**
  - `public.fn_count_operational_residents(p_search text DEFAULT NULL)` — counts non-synthetic residents (`full_name NOT LIKE 'DBA Resident %'`) with optional name/contact search.
  - `public.fn_list_operational_residents(p_search text DEFAULT NULL, p_limit integer DEFAULT 25, p_offset integer DEFAULT 0)` — paginated listing (clamped 1–100) with operational registration counts and last participation timestamps (`a.title NOT LIKE '[DBA-SYNTHETIC]%'`).
  - `public.sp_update_resident(p_resident_id, p_full_name, p_contact_number, p_purok_address, p_actor_user_id, p_actor_username)` — `SECURITY DEFINER` (`search_path = pg_catalog, public`), validates an active `administrator` or `coordinator` in `public.staff_users` matching `p_actor_username`, updates `public.residents`, and writes `resident.updated` to `public.audit_logs` using the database-retrieved `v_actor_username`.
- **Application Layer:**
  - `includes/resident-repository.php` (`ResidentRepository`) & `includes/resident-service.php` (`ResidentService`)
  - `public/residents.php` — paginated directory listing, search, detail view with participation history, and CSRF-protected contact update form.
  - `includes/auth.php` & `config/auth.php` — `manage_residents` permission granted to `administrator` and `coordinator`.
  - `includes/sidebar.php` & `includes/sections/recent-activity.php` — enabled `Residents` navigation link and `resident.updated` activity feed formatting.

---

## 2. Testing Checklist Results

| Category | Check | Result | Evidence |
| :--- | :--- | :--- | :--- |
| **PHP & Integration** | `php -l` on all 7 modified/new PHP files | **PASS** | Zero syntax errors (`resident-repository.php`, `resident-service.php`, `residents.php`, `auth.php`, `config/auth.php`, `sidebar.php`, `recent-activity.php`). |
| **PHP & Integration** | Migration 19 routine signatures, ownership, `SECURITY DEFINER`, `search_path`, and grants | **PASS** | `ROUTINE_COUNT=3`; owner `tulonggis_owner`; `tulonggis_app` `EXECUTE=true`, `PUBLIC` `EXECUTE=false`; `tulonggis_app` has `SELECT=true`, `INSERT/UPDATE/DELETE=false` on `public.residents`. |
| **PHP & Integration** | Search, count, pagination, details, and history | **PASS** | `countOperationalResidents(null) = 5`; `countOperationalResidents('DBA Resident') = 0`; pagination slices distinct IDs; `getResidentWithHistory(50016)` returned 1 operational registration (`ACT-2026-2002`); `getResidentWithHistory(1)` returned `null`. |
| **Access Control** | Guest (`residents.php` unauthenticated) | **PASS** | Redirected to `login.php?next=residents.php`; no resident data exposed. |
| **Access Control** | Resident (`userpogi` via `resident-login.php`) | **PASS** | `Residents` hidden in sidebar; direct `residents.php` navigation redirected to `login.php?next=residents.php`; `auth_user_can(..., 'manage_residents') = false`. |
| **Access Control** | Coordinator (`adminpogi` via `login.php`) | **PASS** | `Residents` visible in sidebar; `residents.php` returned HTTP `200`; `auth_user_can(..., 'manage_residents') = true`. |
| **Access Control** | Administrator (`admin` live browser + `auth_user_can`) | **PASS** | `admin` (`user_id = 1`) signed in (`2026-12-15 12:30:06+08`), completed normal `password-change.php` flow (`password_changed_at = 2026-12-15 12:30:34+08`, `must_change_password = false`), accessed `index.php`, `residents.php` (HTTP `200`), search/reset, and `residents.php?id=50016`; sidebar displayed `Barangay Administrator` (`ADMINISTRATOR`) with `Residents` and `Audit Log` visible; `auth_user_can(..., 'manage_residents') = true`. |
| **Update Procedure** | Valid authorized update (`sp_update_resident`, rolled back) | **PASS** | Updated resident inside transaction, created exactly 1 `resident.updated` audit entry with `actor_username = 'adminpogi'`, and rolled back cleanly (`audit_same=YES`, `resident_same=YES`). |
| **Update Procedure** | Invalid actor ID (`999999`) & mismatched username (`4` / `'admin'`) | **PASS** | Both rejected by PostgreSQL with `Authorized active staff actor is required.`; zero resident changes or audit rows created. |
| **Update Procedure** | Inactive staff & wrong role (`ResidentService::updateResident`) | **PASS** | Both rejected with `ResidentAuthorizationException`. |
| **UI / UX** | Desktop (`1440x900` / `1000x800`) & Mobile (`390x844`) | **PASS** | Civic Ledger layout, search, empty state, detail view, client-side required validation, mobile drawer, and zero horizontal page overflow verified; `0` console errors and `0` unexpected HTTP `>= 400` responses. |
| **Regression** | `scripts/verify_dba_dataset.php` | **PASS** | 9/9 checks passed (`1,000,005` registrations, `25,005` residents, `2,004` activities, `660 MB`). |
| **Regression** | `REG-2026-1000005` status & Apache error log | **PASS** | `REG-2026-1000005` remains `pending`; zero new errors in `C:\xampp\apache\logs\error.log`. |

---

## 3. Defects Found & Resolution

1. **Medium (Accessibility) — `.btn--primary` keyboard focus contrast loss (Fixed):**
   - **Finding:** On `residents.php?id=50016`, tabbing to `Save changes` (`.btn.btn--primary`) triggered Bootstrap 5's `.btn:focus-visible` fallback, stripping the blue background and rendering black text with no focus ring.
   - **Fix:** Added explicit `:focus` and `:focus-visible` rules for `.btn--primary`, `.btn--quiet`, and `.btn--danger` in `public/assets/css/activities.css` preserving fill/text colors and adding a `2px` focus outline (`outline-offset: 2px`).
   - **Re-verification:** Confirmed in browser after updating `includes/head.php` to `activities.css?v=20261215f` (HTTP `200`); `Save changes` retains solid blue background, white text, and visible `2px` focus outline in normal, `:focus`, and `:focus-visible` states with zero console or HTTP `>= 400` errors.
2. **Low (Note) — Narrow viewport / table horizontal scroll on `residents.php?id=50016`:**
   - **Finding:** Below `1100px` (`@media (max-width: 1099.98px)`), `.form-grid` intentionally stacks `.form-aside` below `.form-main`, and the 6-column `Participation history` table scrolls horizontally inside `.report-table-wrap` without page-level overflow. Preserved as designed.

---

## 4. Files Modified During Testing

- `includes/head.php` — bumped `$pageStyles` cache-busting query string from `?v=20261215e` to `?v=20261215f` (`activities.css?v=20261215f`).
- `public/assets/css/activities.css` — added `:focus` / `:focus-visible` styles for `.btn--primary`, `.btn--quiet`, and `.btn--danger`.
- `docs/DEFENSE/RESIDENT_DIRECTORY_IMPLEMENTATION_REPORT.md` — created and updated with final Administrator verification results.

## 5. Remaining Limitations / Notes

- Multi-page browser pagination UI is hidden when total operational residents are `<= 25` (currently `5`); pagination slicing was verified via `ResidentService::listOperationalResidents` (`limit=2`, `offset=0/2`).
- Persistent resident update via HTTP POST was intentionally not committed in the browser to preserve existing operational/demo records; `sp_update_resident` was verified end-to-end inside a rolled-back transaction.
