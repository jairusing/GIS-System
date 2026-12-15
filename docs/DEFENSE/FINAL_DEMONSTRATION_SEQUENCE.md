# TulongGIS — Final Demonstration Sequence (10–12 Minutes)

Use existing `[Demo]` records (`ACT-2026-2002`, `ACT-2026-2003`, `ACT-2026-2004`, and `REG-2026-1000004`) to keep the presentation crisp and predictable.

---

## 1. Public Resident Experience (~2.5 minutes)
1. **Browse Published Activities (`public/activities.php`):**
   - Show Civic Ledger design (`#eceae5` paper canvas, sharp corners, `Host Grotesk` + `IBM Plex Mono`).
   - Point out that guests see only the `3` published `[Demo]` activities (`2,000` synthetic DBA activities are hidden).
2. **Activity Details (`public/activity-details.php?id=4032` — `ACT-2026-2002`):**
   - Show schedule (`Sat, 19 Dec 2026 · 7:00 AM – 11:00 AM`), organizing office, and live slots (`Attendees 1 / 40`, `Volunteers 0 / 15`).
3. **Registration & Duplicate Prevention (`public/register.php?id=4032`):**
   - Submit one live demo resident (or show duplicate prevention using `[Demo] Maria Santos` / `09170001234` → `"An active registration already exists for this resident and activity."`).
4. **Status Lookup (`public/registration-status.php?ref=REG-2026-1000004`):**
   - Look up `REG-2026-1000004` to show `Approved` status and coordinator note.

---

## 2. Coordinator Workspace (~4 minutes)
5. **Authentication & Operational Dashboard (`public/login.php` → `public/index.php`):**
   - Sign in as `adminpogi` (`coordinator`).
   - Show **Operational overview** (`4` activities, `3` published, `3` approved, `0.0%` attendance) and explain the explicit exclusion of the `1,000,000` DBA scale-test registrations.
   - Show **Recent system activity** (`audit_logs`).
6. **Activity Management (`public/activities.php` & `activity-details.php?id=4032`):**
   - Show operational summary cards (`4` total, `3` published) and coordinator controls (`Edit activity`, `Postpone`, `Cancel`, `Complete`).
7. **1M-Row Registration Ledger (`public/registrations.php`):**
   - Show `Showing 25 of 1,000,004 records (Page 1 of 40001)` loading in < 1 second.
   - Filter by `?search=REG-2026-1000004` or `?activity_id=4032`.
8. **Attendance (`public/attendance.php?activity_id=4032`):**
   - Show `Approved: 1`, `Unmarked: 1`, and explain `sp_record_attendance` + `trg_00_attendance_validate_approved` (only approved registrations allowed).
9. **Reports & Exports (`public/reports.php`):**
   - Switch across **Activity**, **Registration**, and **Attendance** tabs, click **Export CSV**, and show **Print / Save PDF**.

---

## 3. Security & DBA Evidence (~4 minutes)
10. **Security & Least Privilege:**
    - Show `http://localhost/TulongGIS/config/database.php` returns `403 Forbidden`.
    - Show `tulonggis_app` cannot run direct `INSERT`/`UPDATE`/`DELETE` and routes all writes through `CALL public.sp_*`.
11. **1M-Row Dataset & `EXPLAIN (ANALYZE, BUFFERS)`:**
    - Show `php scripts\verify_dba_dataset.php` (`9/9 PASS`) and `docs/DBA/baseline_explain.txt` vs `optimized_explain.txt`.
12. **Streaming Replication & Failover (When Phase 3 Is Configured with Raniel's Laptop):**
    - Show `pg_stat_replication` (`streaming` / `sync`), stop PostgreSQL on Jairus while Apache stays running, run `SELECT pg_promote();` on Raniel, verify `pg_is_in_recovery() = false`, and refresh TulongGIS to show automatic reconnection via `target_session_attrs=read-write`.
