# TulongGIS — Coordinator Workflow Audit

- **Audit Date:** 2026-12-15
- **Authenticated Actor Tested:** `adminpogi` (`coordinator`, active) at `http://localhost/TulongGIS/public/` (`1440×900` & `390×844`)
- **Database State:** `1,000,004` registrations (`1,000,000` DBA synthetic + `4` operational/demo), `2,004` activities (`2,000` DBA synthetic + `4` operational/demo), Migration 14 applied.
- **Rules Followed:** Read-only audit; no permanent test records created, no DBA dataset modifications, no schema/replication/account changes.

---

## 1. Feature Inventory & Status Summary

| Module | Feature | Backend / DB | PHP / UI | Live Test Result |
|---|---|---|---|---|
| **1. Activity Management** | Create activity & multi-session schedule | `sp_create_activity` | `activity-create.php`, `activity-form.php` | **PASS (Render & JS)** — 4-step form, 5 categories, 7 offices, add/remove sessions verified; submit not run (no permanent data rule). |
| | Edit activity | `sp_update_activity` | `activity-edit.php?id=4032` | **PASS (Render)** — Pre-fills `ACT-2026-2002` accurately; submit not run. |
| | Publish / Postpone / Cancel / Complete | `sp_change_activity_status` | `activity-details.php?id=4032` | **PASS (Render + Prior Stage 5)** — Transition buttons (`Postpone`, `Cancel`, `Complete`) render; `draft`→`published` verified when creating `[Demo]` activities. |
| | Open / close registration | `status = 'published'` + `registration_deadline` | `activity-edit.php`, `activity-details.php` | **Partial (By Design)** — Controlled via status + deadline; no separate manual open/close toggle. |
| | Capacity calculations | `fn_activity_registration_counts()` | `activity-details.php`, `index.php` | **PASS** — `ACT-2026-2002` shows `1 / 40` attendees (`3%`), `0 / 15` volunteers (`0%`). |
| **2. Registration Management** | List, pagination, search, filters | `fn_list_registrations()`, `fn_count_registrations()`, `fn_activity_filter_options()` | `registrations.php` | **PASS** — `25` rows/page (`Page 1 of 40001`, ~499ms), Page 2 (~807–888ms), `?search=REG-2026-1000004` (~328ms), `?activity_id=4032` (~318ms). |
| | Approve / Reject registrations | `sp_decide_registration` | `registrations.php` (POST + CSRF) | **PASS (Prior Verification + UI Render)** — Buttons render for `pending`; approval verified end-to-end on `REG-2026-1000004`. |
| | Walk-in encoding | `sp_submit_registration` | `register.php?walk_in=1&id=4032` | **PASS (Render)** — Walk-in breadcrumb and form render cleanly. |
| | Duplicate prevention & capacity | `23505` unique index + `sp_submit_registration` | `register.php`, `registration-service.php` | **PASS** — Verified live on `ACT-2026-2002` (`REG-2026-1000004`). |
| | Registration status lookup | `fn_lookup_registration_by_reference()` | `registration-status.php` | **PASS** — Verified live for `REG-2026-1000004` (`Approved`). |
| | Resident registration history | Searchable via `fn_list_registrations` | `sidebar.php` (`Residents` disabled) | **Missing Dedicated Page** — No `residents.php` history view; coordinators can filter `registrations.php?search=<name/contact>`. |
| **3. Attendance Management** | Record present / absent & summaries | `attendance` table, triggers, `sp_record_attendance` (`EXECUTE` granted to `tulonggis_app`), `fn_operational_dashboard_summary()` | `sidebar.php` (`Attendance` disabled) | **Missing PHP/UI** — Database procedure & triggers exist, but no `public/attendance.php` or PHP service method is implemented. |
| **4. Reports & Exports** | Activity / Registration / Attendance reports, PDF & Excel | `fn_operational_dashboard_summary()`, `fn_activity_registration_counts()` | `sidebar.php` (`Reports` disabled) | **Missing** — No `public/reports.php`, PDF generator, or Excel/CSV export exists. |
| **5. Admin & Security** | Role-based permissions (`administrator` vs `coordinator`) | `staff_users`, `tulonggis_app` least-privilege | `includes/auth.php` (`auth_user_can`) | **PASS (Code + Coordinator Browser)** — `admin` (`administrator`) not tested live in browser (`must_change_password = true`). |
| | Password change, logout, CSRF, HTTP 403 | `sp_change_staff_password`, `sp_record_staff_login` | `password-change.php`, `logout.php`, `.htaccess` | **PASS** — `password-change.php` renders cleanly (HTTP `200`, `0` console errors); CSRF & `403` verified. |
| | Audit Log & Settings pages | `audit_logs` readable (`index.php` shows latest 6) | `sidebar.php` (`Audit Log` & `Settings` disabled) | **Missing Dedicated Pages** — Planned placeholders; latest 6 audit entries appear on `index.php`. |

---

## 2. Verified Defects & Gaps (Ranked by Defense Importance)

1. **[High — Scope Decision Needed] Attendance Management UI is missing (`public/attendance.php`):**
   - `sp_record_attendance(p_registration_id, p_status, p_actor_user_id, p_actor_username)` is already implemented and granted to `tulonggis_app`, and `index.php` already displays live `present_count` / `absent_count` from PostgreSQL. Without a minimal `attendance.php` (or marking attendance on `registrations.php` / `activity-details.php`), panelists testing attendance end-to-end will see a disabled sidebar link (`0` attendance records).
2. **[High — Scope Decision Needed] Reports & PDF/Excel Exports are missing (`public/reports.php`):**
   - `Reports` in `sidebar.php` is disabled (`aria-disabled="true"`), and there is no `reports.php` or CSV/Excel/PDF export. If panelists require printable/exportable reports, a lightweight `reports.php` + CSV/print-ready Civic Ledger view can be built without external dependencies.
3. **[Medium] `registrations.php` `<select>` text overflow on `1440×900`:**
   - When `ACT-2026-2002` (`ACT-2026-2002 — [Demo] Barangay Clean-Up Drive — Purok 1 & Creekside`) is selected on `registrations.php`, the option text wraps/overflows below the `42px` `<select>` border. Fix: add `overflow: hidden; text-overflow: ellipsis; white-space: nowrap;` on `.form-select` in [activities.css](file:///c:/xampp/htdocs/TulongGIS/public/assets/css/activities.css).
4. **[Medium] `activities.php` staff summary cards include synthetic DBA rows:**
   - While `index.php` now separates operational counts (`4` activities) from the `2,000` `[DBA-SYNTHETIC]` activities, [activities.php](file:///c:/xampp/htdocs/TulongGIS/public/activities.php) still displays `Total records: 2004` / `Completed: 2000`. Clarify or mirror the operational split so coordinators aren't confused during the demo.
5. **[Medium] `registrations.php` Approve/Reject buttons lack optional `note` input:**
   - `sp_decide_registration` supports an optional `note` (`decision_note`), which displays on `registration-status.php`, but the `Approve` / `Reject` forms in [registrations.php](file:///c:/xampp/htdocs/TulongGIS/public/registrations.php) submit empty notes.
6. **[Low] `config/auth.php` `allowed_next_pages` omits `registrations.php` & `password-change.php`:**
   - Deep-linking to `registrations.php` while logged out redirects to `index.php` after login instead of returning to `registrations.php`.
7. **[Low] `password-change.php` masthead badge reads `"DEMONSTRATION DATA"`:**
   - Set `$dataModeLabel = 'Live records';` in [password-change.php](file:///c:/xampp/htdocs/TulongGIS/public/password-change.php) for consistency with all other live pages.
8. **[Low] `register.php` / `activity-details.php` staff walk-in link:**
   - Authenticated staff viewing `activity-details.php?id=4032` must click `Registrations` first to reach `Encode walk-in` (`register.php?walk_in=1&id=4032`). Adding a direct `Encode walk-in` link on `activity-details.php` for published activities improves coordinator ergonomics.

---

## 3. Console, Network, and Responsive Health
- **Pages Inspected Live:** `activities.php`, `activity-create.php`, `activity-edit.php?id=4032`, `activity-details.php?id=4032`, `registrations.php` (default, `?page=2`, `?search=REG-2026-1000004`, `?activity_id=4032`), `register.php?walk_in=1&id=4032`, and `password-change.php`.
- **Result:** All returned HTTP `200`, **`0` console errors**, **`0` failed network requests**, and **`0` horizontal overflow** at both `1440×900` and `390×844`.
