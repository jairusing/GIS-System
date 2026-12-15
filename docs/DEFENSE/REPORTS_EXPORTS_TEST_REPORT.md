# TulongGIS — Reports & Exports Test Report

- **Date:** 2026-12-15
- **Authenticated Actor Tested:** `adminpogi` (`coordinator`)
- **Database State:** `1,000,004` registrations, `1,000,009` status-history rows, `2,004` activities (unchanged; zero permanent test records created).

---

## 1. Implementation Summary

- **[ReportService](file:///c:/xampp/htdocs/TulongGIS/includes/report-service.php):**
  - **Activity Report (`activityReport`):** Queries operational activities (`WHERE a.title NOT LIKE '[DBA-SYNTHETIC]%'`), joined with `activity_categories`, `organizing_offices`, `activity_sessions`, and `public.fn_activity_registration_counts(a.activity_id)`. Supports `status` and `category_id` filters.
  - **Registration Report (`registrationReport`, `countRegistrationReport`):** Queries operational registrations (`WHERE a.title NOT LIKE '[DBA-SYNTHETIC]%'`) with `activity_id`, `status`, and `role` (`attendee`/`volunteer`) filters and `25`/page pagination. Omits resident contact numbers and ages from exports/tables.
  - **Attendance Report (`attendanceReport`, `countAttendanceReport`, `attendanceTotals`):** Queries approved operational registrations left-joined to `public.attendance`, returning `Approved`, `Present`, `Absent`, and `Unmarked` totals and per-participant status (`present`/`absent`/`unmarked`).
  - **CSV Safety (`sanitizeCsvCell`):** Outputs UTF-8 BOM (`\xEF\xBB\xBF`) for Microsoft Excel compatibility and neutralizes spreadsheet formula prefixes (`=`, `+`, `-`, `@`, `\t`, `\r`).
- **[reports.php](file:///c:/xampp/htdocs/TulongGIS/public/reports.php):**
  - Protected by `auth_require_staff()` + `auth_user_can($authUser, 'view_reports')` (enabled for `administrator` and `coordinator` in [auth.php](file:///c:/xampp/htdocs/TulongGIS/includes/auth.php) and `allowed_next_pages` in [config/auth.php](file:///c:/xampp/htdocs/TulongGIS/config/auth.php)).
  - Applies identical active filters to both the HTML table and `?export=csv`.
  - Includes Civic Ledger report tabs, `Export CSV`, `Print / Save PDF` (`window.print()`), empty states, and `Asia/Manila` generation timestamps.
- **[sidebar.php](file:///c:/xampp/htdocs/TulongGIS/includes/sidebar.php) & [activities.css](file:///c:/xampp/htdocs/TulongGIS/public/assets/css/activities.css):**
  - Enabled the `Reports` navigation link and added responsive `.report-table-wrap` scrolling plus `@media print` rules for clean browser PDF printing.

---

## 2. Verification Results

| Check | Result | Evidence |
|---|---|---|
| **PHP Lint (`php -l`)** | **PASS** | `0` syntax errors across `report-service.php`, `reports.php`, `auth.php`, `config/auth.php`, `sidebar.php`, `head.php`. |
| **Impeccable Detector** | **PASS** | `impeccable.cmd detect --json --changed` returned `[]`. |
| **Activity Report (Browser + Service)** | **PASS** | HTTP `200`, `4` operational activities (`ACT-2026-2004`, `2003`, `2002`, `0001`), `0` `[DBA-SYNTHETIC]` rows. |
| **Registration Report & Filters** | **PASS** | HTTP `200`, `4` operational registrations (`REG-2026-1000004`, `0000003`, `0000002`, `0000001`); filtering `Type=Attendee` + `Status=Approved` returned `2` matching rows (`REG-2026-1000004`, `REG-2026-0000001`). |
| **Attendance Report & Totals** | **PASS** | HTTP `200`, totals `Approved: 3`, `Present: 0`, `Absent: 0`, `Unmarked: 3`, listing all `3` approved operational rows. |
| **CSV Export & Formula Guard** | **PASS** | `reports.php?report=registrations&export=csv` returned HTTP `200`, `text/csv; charset=UTF-8`, `649` bytes (header + `4` operational rows); `sanitizeCsvCell('=CMD()')` verified. |
| **Authorization (Unauthenticated)** | **PASS** | `reports.php` and `reports.php?report=registrations&export=csv` returned `HTTP/1.1 302 Found` → `login.php?next=reports.php...`. |
| **Mobile `390×844` & Console Health** | **PASS** | `bodyWidth = 380px` across all 3 tabs (table scrolls inside `.report-table-wrap`), `0` console errors, `0` failed requests. |
| **DBA Dataset Suite** | **PASS** | `php scripts\verify_dba_dataset.php` passed `9/9` (`1,000,004` registrations, `1,000,009` history rows, `2,004` activities). |

---

## 3. Remaining Limitations

- Print/Save PDF styling (`@media print`) was inspected in CSS; an actual PDF file was not generated from a print dialog in headless automation.
- CSV export was verified via HTTP response headers and byte payload (`649` bytes), not opened interactively in Microsoft Excel.
