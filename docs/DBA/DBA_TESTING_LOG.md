# TulongGIS — DBA Testing Log

> Status: **Stage 1 verified (2026-12-12); DBA Phase 2 1M+ dataset & `EXPLAIN ANALYZE` verified (2026-12-14).**
> Replication/failover phase is pending.

## 2026-12-14 — DBA Phase 2: 1,000,000+ dataset & `EXPLAIN (ANALYZE, BUFFERS)` verification

- Executed `database/09_generate_dba_dataset.sql` in batched commits with all triggers and
  constraints enabled (~33 minutes for 1,000,000 registrations + 1,000,000 automatic
  `registration_status_history` rows + 25,000 residents + 2,000 activities).
- `php scripts/verify_dba_dataset.php` passed **9/9 checks**: `1,000,003` registrations
  (`600,002` approved, `220,000` pending, `110,001` rejected, `70,000` cancelled),
  `25,003` residents, `2,001` activities, `1,000,006` registration history rows, `0`
  duplicate active registrations, `0` capacity overruns, `ACT-2026-0001` preserved,
  `tulonggis_app` least-privilege intact, database size `558 MB`.
- Captured `EXPLAIN (ANALYZE, BUFFERS)` before (`docs/DBA/baseline_explain.txt`) and after
  `database/10_dba_indexes_and_optimization.sql` (`docs/DBA/optimized_explain.txt`):
  - `Q1` (reference lookup): `574.814 ms` (`Parallel Seq Scan`, 21,589 buffers) →
    `0.094 ms` (`Index Scan` on `idx_registrations_reference_upper`, 10 buffers).
  - `Q2` (pending queue top 50): `4.870 ms` (`Incremental Sort`) → `0.779 ms` (`Index Scan`
    on `idx_registrations_pending_created`).
  - `Q4` (`fn_activity_registration_counts` single): `0.478 ms`; `Q5` (resident history):
    `0.831 ms`.
  - Full report: `docs/DBA/DBA_PHASE2_BENCHMARK_REPORT.md`.

## 2026-12-13 — Read-only DBA workstream audit and baseline capture

- Audited the live PostgreSQL 18.6 (`x86_64-windows`, 64-bit) `tulonggis` database and
  DBA documentation in read-only mode (no files, database objects, data, PostgreSQL
  settings, or unfinished Stage 3 files modified).
- Verified live object inventory: 9 tables (`staff_users`: 1, `activity_categories`: 4,
  `organizing_offices`: 6, `audit_logs`: 15, remaining tables: 0), 36 indexes in
  `public`, 18 non-internal triggers, 13 stored functions (`prokind = 'f'`), and **0
  stored procedures (`prokind = 'p'`)**.
- Verified roles: `postgres` (superuser/replication), `tulonggis_owner` (`NOLOGIN`), and
  `tulonggis_app` (`LOGIN`, least privilege). No dedicated replication or read-only
  roles exist yet.
- Verified replication/WAL readiness settings: `wal_level = replica`,
  `max_wal_senders = 10`, `max_replication_slots = 10`, `hot_standby = on`,
  `listen_addresses = *`, `port = 5432`, `data_checksums = on`, `wal_log_hints = off`,
  `archive_mode = off`, `wal_keep_size = 0` MB, `pg_stat_replication` = 0,
  `pg_replication_slots` = 0, `pg_is_in_recovery() = false`.
- Confirmed `C:\Program Files\PostgreSQL\18\bin\` contains `psql.exe`,
  `pg_basebackup.exe`, and `initdb.exe`; Windows Service Control Manager access is
  unavailable inside the standard sandboxed shell (elevated Windows Administrator access
  required for DBA Phase 1A execution).
- Identified verification baseline constraint: `scripts/verify_stage1.php` asserts an
  exact 18-trigger list; it must remain preserved intact, and future DBA triggers/objects
  must be verified via separate additive DBA verification scripts.
- Confirmed `ACT-YYYY-NNNN` reference rules cap `activities` at 9,999 rows per year
  (`chk_activity_reference_counters_last_number`), establishing that the 1M+
  `generate_series()` dataset requires Stage 4/5 `residents`, `registrations`, and
  `attendance` tables.

## 2026-12-12 — Stage 1 database foundation verification

- Environment: PostgreSQL 18.6; PHP 8.2.12; `pdo_pgsql` enabled; database `tulonggis`.
- Migration scripts applied: `00_create_database_and_role.sql`, `01_tables.sql`,
  `02_constraints_and_indexes.sql`, `03_functions_and_triggers.sql`,
  `04_seed_reference_data.sql`, `05_privileges.sql`.
- SQL verification: `database/verify_stage1.sql` passed inside a transaction and rolled
  all test changes back. No test activities or staff remained.
- PHP verification: `scripts/verify_stage1.php` passed 34 checks.
- Connected as `tulonggis_app`; session timezone confirmed `Asia/Manila`.
- Expected nine tables, eighteen triggers, the initial-history partial unique index, and
  the audit actor `RESTRICT` delete rule were present.
- Seeded counts verified: 4 categories, 6 organizing offices.
- Reference generation verified as `ACT-2099-0001`, `ACT-2099-0002`, and
  `ACT-2100-0001`; counter overflow at 9999 correctly failed and rolled back.
- Initial history checks passed:
  - Draft creation with one `NULL → draft` row.
  - Direct publish with one `NULL → published` row.
  - Draft then publish in one transaction with one `NULL → draft` row plus the transition.
  - Missing, mismatched, and duplicate initial history rows were rejected.
- Session checks passed: at least one session required at commit; deleting the only
  session was rejected.
- Terminal checks passed: completed activities rejected updates, new sessions, and new
  posters; valid published/postponed transitions were allowed.
- Append-only checks passed: status history and audit log updates/deletes were rejected.
- Audit actor `RESTRICT` prevented deleting a referenced staff account.
- Least-privilege checks passed:
  - App can read staff/lookups/activities, insert/update activities, manage sessions and
    posters, and append history/audit logs.
  - App cannot delete activities, update history/audit rows, write the reference counter,
    update staff role/is_active, create schema objects, or execute the reference helper.
  - App can update only approved staff columns, including `last_login_at`.
- Inactive category insertion was rejected.
- Apache security smoke test: direct requests to `config/`, `includes/`, `database/`,
  `scripts/`, `docs/`, and `backups/` returned 403; public application pages returned 200.
- Result: **Stage 1 verification passed.**

## 2026-12-11 — Documentation accuracy audit
- Database docs audited against approved decisions.
- Confirmed: separate attendee/volunteer capacities; auto-close at deadline/capacity;
  no waitlist; minimal resident records (no email); private view-only identity documents.
- Identity-document 30-day deletion recorded as a provisional recommendation, not confirmed.
- No database testing performed.

## 2026-12-11 — Initial setup
- No database testing performed.
- Database engine decision recorded: PostgreSQL via PDO.
- Conceptual entities documented; detailed schema Pending clarification.

## Planned Database Tests & Required Thesis Evidence (future)
- Schema integrity and constraint verification — **Stage 1 passed.**
- Relationship and foreign key validation — **Stage 1 passed for activity foundation;
  Stage 4/5 tables pending.**
- Privacy checks: identity documents private, no download — Pending implementation.
- Audit log write verification — **Stage 1 append-only and write checks passed;
  automated DB audit triggers pending DBA Phase 1B.**
- **Requirement 1 (1,000,000+ realistic relational records — DBA Phase 2):** versioned
  `generate_series()` script, SQL `COUNT(*)` per table summing to ≥ 1,000,000 rows,
  `ACT-YYYY-NNNN` counter verification (`≤ 9999`), execution timing log, and terminal
  screenshot.
- **Requirement 2 (Indexes & `EXPLAIN ANALYZE` optimization — DBA Phase 3):** `\di+` /
  `pg_indexes` listing, before-and-after `EXPLAIN (ANALYZE, BUFFERS)` query plans for
  real TulongGIS queries (search, dashboard metrics, pending registrations, capacity
  checks, resident history, audit filtering) showing latency/buffer improvements.
- **Requirement 3 (Operational stored functions & procedures — DBA Phase 1B & 2):**
  `\df+` / `pg_proc` listing (`prokind = 'f'` and `'p'`), SQL execution outputs for
  operational routines (`CALL` / `SELECT`), rollback/error tests, and `GRANT EXECUTE`
  verification via additive DBA verification scripts.
- **Requirement 4 (Roles, grants & least privilege — DBA Phase 1A, 1B & 2):** `\du` /
  `pg_roles` listing (`tulonggis_owner`, `tulonggis_app`, `tulonggis_replicator`,
  `tulonggis_readonly`), `has_table_privilege` / `has_column_privilege` matrix, and
  negative `insufficient_privilege` proof outputs.
- **Requirement 5 (Triggers — DBA Phase 1B & 2):** `pg_trigger` listing, positive and
  negative tests for integrity, automated `audit_logs` capture, capacity/deadline
  auto-close, and attendance validation, verified without weakening `verify_stage1.php`.
- **Requirement 6 (Physical streaming replication — DBA Phase 1A, requires explicit
  authorization):** sanitized `postgresql.conf` / `pg_hba.conf` excerpts,
  `pg_basebackup` output, `pg_stat_replication` (`state = 'streaming'`, LSNs) on primary,
  `pg_is_in_recovery() = true` & `pg_stat_wal_receiver` on standby, and live write
  replicated to standby.
- **Requirement 7 (Monitoring, failure handling, promotion & recovery — DBA Phase 1A,
  requires explicit authorization):** lag/slot monitoring outputs, simulated primary stop,
  standby promotion (`pg_ctl promote` / `pg_is_in_recovery() = false`), screenshot/check
  of TulongGIS running against promoted standby, `pg_rewind` (or rebuild) failback log,
  and `pg_dump`/`pg_basebackup` backup-and-restore verification.
- Identity-document deletion after retention period (30-day proposal) — Pending
  clarification.
