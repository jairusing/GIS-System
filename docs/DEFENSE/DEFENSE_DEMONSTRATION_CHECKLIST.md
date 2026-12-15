# TulongGIS — Thesis Defense Demonstration Checklist

- **Purpose:** Structured live demo sequence for panelists covering **Web Development**, **UI/UX (Civic Ledger)**, and **Database Administration (DBA)**.
- **Pre-Defense Prerequisite:** Seed/publish **2–3 realistic Barangay Balele activities** so public browsing, activity details, and registration work live without empty states.

---

## 1. Pre-Demo Verification (15 Minutes Before Panel)

1. Confirm XAMPP **Apache** is running and **PostgreSQL 18.6** (`postgresql-x64-18`) is healthy.
2. Verify `http://localhost/TulongGIS/public/activities.php` shows ≥ 2 published activities with open slots.
3. Have one **Coordinator** account ready (and an **Administrator** account if demonstrating admin-only boundaries).
4. Confirm `1,000,003` registrations and `1,000,006` history rows are intact (`php scripts\verify_dba_dataset.php`).
5. Keep `docs/DBA/baseline_explain.txt`, `docs/DBA/optimized_explain.txt`, and `docs/DBA/DBA_PERFORMANCE_ISSUE_REPORT.md` open in a terminal/editor for instant DBA evidence.
6. If Phase 3 replication is active with Raniel's laptop, confirm `SELECT * FROM pg_stat_replication;` shows `streaming` / `sync`.

---

## 2. Suggested Live Demonstration Sequence

### Part A — Public Resident Workflow & Civic Ledger UI (~3 minutes)
1. **Browse Published Activities (`public/activities.php`):**
   - Show Civic Ledger aesthetic (warm paper `#eceae5`, sharp `0px` corners, `Host Grotesk` + `IBM Plex Mono`, restrained blue accents) and explain why guests see *only* `published` activities.
   - Toggle mobile viewport (`390×844` in DevTools) to show responsive stacking and drawer navigation.
2. **Activity Details (`public/activity-details.php?id=...`):**
   - Show multi-session schedule, location, organizing office, and real-time remaining slots.
3. **Public Registration (`public/register.php`):**
   - Submit a registration (attendee or volunteer) without requiring a resident account.
   - Highlight the generated `REG-YYYY-NNNNNNN` reference number on `registration-status.php`.
   - Submit the same resident again for the same activity to demonstrate **duplicate-registration prevention** (`sp_submit_registration` + unique partial index).
4. **Reference Status Lookup (`public/registration-status.php`):**
   - Look up the newly issued `REG-YYYY-NNNNNNN` reference (shows `Pending`).

### Part B — Coordinator Workflow & Security (~4 minutes)
5. **Authentication (`public/login.php`):**
   - Briefly show unauthorized access to `registrations.php` redirects to `login.php`, then sign in as Coordinator.
6. **Coordinator Dashboard (`public/index.php`):**
   - Show overview workspace (note: wire to live DB before defense, or explain prototype scope clearly if still on demo strip).
7. **Activity Management (`public/activities.php`, `activity-create.php` / `activity-edit.php`):**
   - Show paginated staff ledger (`25`/page), status badges, and status-transition enforcement (`draft` → `published` → `completed`).
8. **Registration Management (`public/registrations.php`):**
   - Filter by `Pending` or search by resident/reference across **1,000,003+ records** to demonstrate sub-second paginated response.
   - **Approve** one registration and **Reject** another (with a coordinator note), then re-check `registration-status.php` to prove the resident's public status and activity slot count updated immediately.

### Part C — DBA & High-Availability Evidence (~5 minutes)
9. **Least-Privilege & Stored Procedures:**
   - Show `tulonggis_app` cannot run direct `INSERT`/`UPDATE`/`DELETE` on `registrations`, while all PHP CUD calls route through `CALL public.sp_*`.
   - Show `http://localhost/TulongGIS/config/database.php` and `backups/` return **HTTP `403 Forbidden`**.
10. **1M+ Dataset & Query Optimization (`EXPLAIN (ANALYZE, BUFFERS)`):**
    - Compare `baseline_explain.txt` vs `optimized_explain.txt` (B-tree, partial pending index, and `pg_trgm` GIN indexes + `UNION` search optimization).
11. **Triggers & Audit Trail:**
    - Show `registration_status_history` and `audit_logs` automatically populated by triggers/procedures on approval/rejection.
12. **Streaming Replication & Manual Failover (Week 14 Procedure, when Raniel's laptop is paired):**
    - Show matching row counts on Primary (Jairus) and Standby (Raniel).
    - Stop PostgreSQL on Jairus while keeping Apache running; promote Raniel via `SELECT pg_promote();` and verify `SELECT pg_is_in_recovery();` returns `false`.
    - Refresh TulongGIS in browser to show PHP reconnecting via `target_session_attrs=read-write`.
