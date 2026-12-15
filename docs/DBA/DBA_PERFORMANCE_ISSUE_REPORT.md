# TulongGIS — DBA Performance Investigation Report (Read-Only)

- **Date:** 2026-12-14
- **Database State:** `tulonggis` (`630 MB`), `1,000,003` `registrations`, `1,000,006` `registration_status_history`, `25,003` `residents`, `2,001` `activities`
- **Investigation Scope:** Strictly read-only. No files, indexes, stored routines, or database settings were altered.

---

## 1. Measured Response & Execution Times

### Guest HTTP Endpoints (`http://localhost/TulongGIS/public/`)
| Page | Measured HTTP Time | Response Size | Notes |
|---|---|---|---|
| `login.php` | `102.9 ms` | `4,275 B` | Fast |
| `activities.php` (guest, 0 published) | `151.5 ms` | `8,142 B` | PHP/DB: `22.48 ms` |
| `registration-status.php?ref=REG-2026-1000003` | `140.4 ms` | `9,054 B` | PHP/DB: `4.75 ms` (SQL `0.094 ms`) |
| `register.php` | `164.9 ms` | `5,913 B` | Fast |

### PHP Service & PostgreSQL Benchmarks (CLI against `tulonggis_app`)
| Operation / Page Dependency | Measured Time | Rows Returned | Source / Notes |
|---|---|---|---|
| `RegistrationService::listRegistrations(null, null, null)` (`registrations.php`) | **OOM crash (~30s, 512 MB exhausted)** | `1,000,003` attempted | Observed twice in `C:\xampp\apache\logs\error.log` |
| `SELECT count(*) FROM fn_list_registrations(NULL, NULL, NULL)` | `7,687.03 ms` | `1,000,003` | Full 1M-row join |
| `EXPLAIN ANALYZE fn_list_registrations(NULL, NULL, NULL) LIMIT 50` | `3,002.015 ms` | `50` | `Seq Scan` + `Hash Join` + top-N sort (`6,905 hit / 14,398 read`) |
| `ActivityService::listActivities(false)` (staff `activities.php` & `registrations.php` filter) | `1,980.10 ms` | `2,001` | Aggregates 1M registrations + 2,001 N+1 session queries |
| `EXPLAIN ANALYZE fn_activity_registration_counts(NULL)` | `1,682.421 ms` | `2,001` | Full `Seq Scan` on `registrations` (`6,379 hit / 14,492 read`) |
| `Q3_coordinator_search_ilike` (cross-table `OR` `ILIKE`) | `1,603.363 ms` | `49` | `Parallel Seq Scan` on `registrations` (`6,313 hit / 15,876 read`) |
| `fn_dashboard_summary()` | `237.68 ms` (`318.138 ms` EXPLAIN) | `1` | `Index Only Scan` (not yet wired into `index.php`) |
| `pg_stat_statements` | Not installed | — | `has_pg_stat_statements = false` |

---

## 2. Root Causes Ranked by Severity

### Critical — #1: Unbounded 1,000,003-row fetch in `public/registrations.php` (causes ~30s hang + 512 MB OOM + session-lock blocking)
- **Evidence (`C:\xampp\apache\logs\error.log`):**
  ```text
  [Mon Dec 14 22:29:22.891188 2026] [php:error] PHP Fatal error: Allowed memory size of 536870912 bytes exhausted in C:\xampp\htdocs\TulongGIS\includes\registration-repository.php on line 42
  [Mon Dec 14 22:29:58.068082 2026] [php:error] PHP Fatal error: Allowed memory size of 536870912 bytes exhausted in C:\xampp\htdocs\TulongGIS\includes\registration-repository.php on line 42
  ```
- **Mechanism:**
  1. [registrations.php](file:///c:/xampp/htdocs/TulongGIS/public/registrations.php#L79-L83) calls `RegistrationService::listRegistrations()` → `RegistrationRepository::listRegistrations()` ([registration-repository.php](file:///c:/xampp/htdocs/TulongGIS/includes/registration-repository.php#L34-L45)), which runs `SELECT * FROM public.fn_list_registrations(:activity_id, :status, :search)` with **no `LIMIT`/`OFFSET`** and calls `fetchAll()` on `1,000,003` rows.
  2. **Why navigating to `index.php` or `activities.php` also stalled for ~30s:** PHP's default file session handler holds an exclusive lock from `session_start()` until the request exits. While `registrations.php` churns for ~30s before exhausting `512 MB`, every subsequent navigation in the same browser blocks on `session_start()`.
  3. **Secondary SQL issue in `fn_list_registrations`:** In [07_stored_procedures_and_functions.sql](file:///c:/xampp/htdocs/TulongGIS/database/07_stored_procedures_and_functions.sql#L569-L619), `ORDER BY CASE r.status WHEN 'pending' THEN 0 WHEN 'approved' THEN 1 ELSE 2 END, r.created_at DESC, r.registration_id DESC` prevents index-ordered retrieval when `p_status` is `NULL`, forcing a `1,000,003`-row `Seq Scan` + `Hash Join` (`3,002 ms` even with `LIMIT 50`).

### High — #2: Staff `activities.php` & `registrations.php` trigger 1M-row aggregation + 2,001 N+1 queries
- **Files:** [activity-repository.php](file:///c:/xampp/htdocs/TulongGIS/includes/activity-repository.php#L105-L120), [activity-service.php](file:///c:/xampp/htdocs/TulongGIS/includes/activity-service.php#L73-L79), [activities.php](file:///c:/xampp/htdocs/TulongGIS/public/activities.php#L21-L24), [registrations.php](file:///c:/xampp/htdocs/TulongGIS/public/registrations.php#L78).
- **Mechanism:**
  1. `ActivityRepository::listActivities(false)` joins `fn_activity_registration_counts(NULL)`, which performs a full `Seq Scan` over `1,000,003` `registrations` (`1,682.421 ms`, `20,871` buffers).
  2. `ActivityService::listActivities()` maps every row through `normalizeActivity()`, firing **2,001 separate N+1 `sessionsForActivity()` queries** (`1,980.10 ms` total PHP/DB time).
  3. `registrations.php` line 78 calls `$activityService->listActivities(false)` solely to populate the `<select id="regActivityFilter">` dropdown, paying the full `~2.0s` cost on every load.
  4. `activities.php` renders all `2,001` HTML cards into the DOM for client-side JS filtering.

### Medium — #3: Cross-table `OR` `ILIKE` search in `fn_list_registrations`
- **File:** [07_stored_procedures_and_functions.sql](file:///c:/xampp/htdocs/TulongGIS/database/07_stored_procedures_and_functions.sql#L609-L614).
- **Mechanism:** `r.reference ILIKE ... OR res.full_name ILIKE ... OR res.contact_number ILIKE ...` spans two tables (`registrations` and `residents`), preventing PostgreSQL from using the `pg_trgm` GIN indexes (`1,603.363 ms` `Parallel Seq Scan`).

---

## 3. Recommended Fixes (Awaiting Approval)

1. **Paginate `registrations.php` + `fn_list_registrations()` (Fixes #1 & #3):**
   - Update `fn_list_registrations()` (and add `fn_count_registrations()` or window count / capped count) to accept `p_limit integer DEFAULT 25` and `p_offset integer DEFAULT 0`.
   - Default `registrations.php` to `status = 'pending'` (or use `idx_registrations_pending_created` directly when `p_status = 'pending'`, avoiding `CASE` in `ORDER BY`), and add `Previous` / `Next` pagination controls preserving `activity_id`, `status`, and `search`.
   - Rewrite the search filter using a `UNION` of `pg_trgm`-indexed matches on `registrations` (`reference`) and `residents` (`full_name`, `contact_number`) when `p_search` is provided.
   - **Estimated improvement:** `registrations.php` from **30s / 512 MB crash** → **`< 20–50 ms`** (pending queue) and **`< 50 ms`** (search).
2. **Eliminate `1M`-row scan & 2,001 N+1 queries on staff `activities.php` & `registrations.php` (Fixes #2):**
   - Add a lightweight `fn_activity_filter_options()` (or `SELECT activity_id, reference, title FROM activities` without registration counts/sessions) for `registrations.php` dropdowns (**`< 2 ms`** vs `~2.0s`).
   - Paginate `activities.php` server-side for staff (e.g., 25 activities per page with server-side `search`, `status`, `category_id` filters), compute registration counts only for the visible 25 `activity_id`s (using `idx_registrations_activity_status_role`), and batch-load `activity_sessions` in 1 query (`WHERE activity_id = ANY(...)`) instead of 2,001 N+1 queries.
   - **Estimated improvement:** Staff `activities.php` from **`~2.0s` + 2,001 queries** → **`< 30–60 ms`**.
3. **Risks to existing functionality:**
   - Moving `activities.php` to server-side pagination changes filter behavior from pure client-side JS filtering to form submit / query params (preserving the exact same filter controls and Civic Ledger layout).
   - Adding parameters to `fn_list_registrations()` requires updating its `GRANT EXECUTE` signature in `08_stage5_privileges.sql` / an additive migration.


---

## 4. Post-Fix Verification & Actual Measured Timings (2026-12-14)

Migration [11_dba_performance_functions.sql](file:///c:/xampp/htdocs/TulongGIS/database/11_dba_performance_functions.sql) was applied and verified against the intact `1,000,003`-row dataset (`660 MB`).

### Verification Suites
- **PHP syntax checks:** 0 errors across all 6 modified PHP files.
- **`php scripts/verify_dba_dataset.php`:** **9/9 PASS** (`1,000,003` registrations, `1,000,006` history rows, `25,003` residents, `2,001` activities, `ACT-2026-0001` preserved).
- **`php scripts/verify_stage5.php`:** **19/19 PASS** (all direct CUD denied; procedures, triggers, capacity, duplicate, and attendance checks pass inside rollback transaction).
- **`tulonggis_app` least privilege:** Confirmed `0` direct `INSERT`/`UPDATE`/`DELETE` table privileges; `EXECUTE` granted on the 4 new read functions.
- **Apache & PHP error logs:** `0` new errors after migration 11.

### Actual Before vs. After Measurements

| Page / Operation | Before (Measured) | After (Measured) |
|---|---|---|
| `registrations.php?page=1` (`25` of `1,000,003`) | **~30s / 512 MB OOM fatal error** | **`241.88 ms`** (query `26.71 ms` + count `211.17 ms`) |
| `registrations.php?page=2` | Unusable (OOM) | **`189.47 ms`** (query `2.17 ms`) |
| `registrations.php?status=pending` (`25` of `220,000`) | `3,002.015 ms` (`LIMIT 50` EXPLAIN) / OOM | **`99.07 ms`** (query `1.17 ms` + count `56.59 ms`) |
| `registrations.php?search=DBA+Resident+05000` | `1,603.363 ms` (`Q3` EXPLAIN) / OOM | **`87.18 ms`** (query `25.54 ms`, `UNION` + `pg_trgm`) |
| `activityFilterOptions(100)` | `1,980.10 ms` (loaded full `activities`) | **`16.17 ms`** |
| `activities.php?page=1` (staff, `25` of `2,001`) | `1,980.10 ms` + `2,001` N+1 queries | **`106.08 ms`** (page query `57.05 ms`, 0 N+1) |
| `activities.php?page=2` (staff) | — | **`98.71 ms`** |
| `index.php` (authenticated dashboard render) | Blocked on `registrations.php` session lock | **`4.59 ms`** |
| Public `activities.php` / `registration-status.php` / `register.php` / `login.php` | `102.9–164.9 ms` HTTP | **`80.9–170.9 ms`** HTTP |

### Remaining Notes
- `fn_count_registrations(NULL, NULL, NULL)` takes `~211 ms` to count all `1,000,003` rows on `"All statuses"` (already fast, `< 0.25s`).
- **Readiness:** Application is responsive under `1,000,003` records and **ready for DBA Phase 3 replication setup**.
