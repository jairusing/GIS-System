# TulongGIS — Known Limitations & Unverified Scope

This document records honest prototype boundaries, deferred features, and items not yet verified in live execution as of **2026-12-15**.

---

## 1. DBA Phase 3 (High Availability & Streaming Replication)
- **Status:** **Prepared, not executed or tested.**
- **Details:** `database/12_phase3_create_replicator.sql`, `database/13_phase3_create_replication_slot.sql`, and `docs/DBA/DBA_PHASE3_REPLICATION_PLAN.md` are prepared, but Raniel's Standby laptop has not yet been audited or paired.
- **Unverified:** `pg_basebackup`, `pg_stat_replication` synchronous streaming, manual failover via `SELECT pg_promote();`, PHP multi-host reconnection (`target_session_attrs=read-write` in `includes/db.php`), and `pg_rewind` recovery remain untested.
- **Backup Restore Test:** `pg_restore -l` succeeded (`EXIT_CODE=0`, `260` TOC entries), but a full restore into a temporary database (`tulonggis_restore_test`) has not yet been executed.

---

## 2. Prototype Scope Exclusions (Intentional)
- **Disabled Sidebar Placeholders:** `Documentation`, `Residents`, `Audit Log`, and `Settings` remain disabled (`aria-disabled="true"`) in `includes/sidebar.php`. (Latest 6 `audit_logs` entries are visible on `public/index.php`, and resident registrations can be searched on `public/registrations.php`.)
- **Excluded Future Features:** AI-assisted volunteer matching, SMS/email notifications, service-hour tracking, and public file/ID-document uploads are out of scope for this prototype.
- **No Registration Delete Procedure:** Registrations cannot be deleted via `tulonggis_app` stored procedures (`sp_decide_registration` transitions `pending` → `approved`/`rejected`).

---

## 3. Items Verified by Code/CSS/Transaction Only (Not Interactive Browser Mutation)
- **Administrator (`admin`) Role:** `auth_user_can()` enforces `administrator`-only permissions in code, but only `adminpogi` (`coordinator`) was tested interactively in the browser (`admin` has `must_change_password = true`).
- **Live Browser Attendance `POST`:** `AttendanceService::recordAttendance()` → `sp_record_attendance()` was verified inside a rolled-back PostgreSQL transaction; clicking `Present`/`Absent` in the live browser was skipped to avoid creating permanent attendance rows before December 19, 2026.
- **Activity Edit/Postpone/Cancel/Complete Browser `POST`:** Verified in `activity-edit.php`/`activity-details.php` UI rendering and `ActivityService`; not submitted on `[Demo]` activities to preserve clean demo state.
- **Excel & PDF Desktop Output:** CSV export (`text/csv; charset=UTF-8`, UTF-8 BOM, `649` bytes) and `@media print` CSS were verified, but files were not opened in desktop Microsoft Excel or printed to a physical PDF file.

---

## 4. Minor Non-Blocking UI / Engineering Notes
- On `attendance.php?activity_id=4032` at `1440×900`, the participant name `[Demo] Maria Santos` wraps word-by-word inside a narrow left card column.
- `includes/auth.php` does not call `session_write_close()` before read-only DB queries.
- `registrations.php` Approve/Reject buttons submit without an optional coordinator `note` input field.
