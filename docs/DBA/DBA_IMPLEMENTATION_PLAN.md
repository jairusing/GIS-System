# TulongGIS — DBA Implementation Plan

> Status: **Stage 1 implemented (2026-12-12); Stage 2 authentication implemented
> (2026-12-13); Stage 3 activity repository/service layer implemented (2026-12-14);
> DBA audit and dependency-aware plan updated (2026-12-13).** The activity UI is not
> connected yet, and the remaining application/DBA phases are pending. The original plan
> is preserved at the end.

## 1. Current State

- Database `tulonggis` exists on PostgreSQL 18.6.
- Roles `tulonggis_owner` (no login) and `tulonggis_app` (login, least privilege) exist.
- Activity Management schema is implemented with nine tables, indexes, functions,
  triggers, provisional reference data, and grants.
- PDO connection helper `includes/db.php` exists and enforces `Asia/Manila`.
- Apache deny rules protect `config/`, `includes/`, `database/`, `scripts/`, `docs/`, and
  `backups/` from direct HTTP access.
- Activity pages use live records through the Stage 3 repository/service layer. Stage 4
  connects listing, details, create, edit, and approved status actions; poster upload is
  still deferred.
- Stage 2 staff authentication, password change, logout, timeout, CSRF, route protection,
  and role checks are implemented. Staff authentication uses `staff_users`; initial-admin
  bootstrap is CLI-only.
- Stage 3 verification exercised activity creation, editing, sessions, status transitions,
  history, audit, and least-privilege grants inside a transaction and committed no data.
- No staff administration UI, registration/resident tables, identity documents,
  attendance, documentation photos, backup automation, or replication.
- Stage 1 verification rolled all test data back; later auth verification left one
  Administrator and authentication audit events.
- Read-only PostgreSQL 18.6 audit (2026-12-13) confirmed: 9 tables (`staff_users`: 1,
  `activity_categories`: 4, `organizing_offices`: 6, `audit_logs`: 15, remaining tables:
  0), 36 indexes, 18 non-internal triggers, 13 stored functions (`prokind = 'f'`), **0
  stored procedures (`prokind = 'p'`)**, and replication-ready server defaults
  (`wal_level = replica`, `max_wal_senders = 10`, `max_replication_slots = 10`,
  `hot_standby = on`, `listen_addresses = *`, `port = 5432`, `data_checksums = on`,
  `wal_log_hints = off`, `archive_mode = off`, `wal_keep_size = 0` MB) with 0 active
  replication connections or slots.
- `scripts/verify_stage1.php` verifies an exact 18-trigger Stage 1 baseline; that check
  must be preserved intact, with future DBA objects verified through separate additive
  DBA verification scripts.

## 2. Stage 1 Completed (2026-12-12)

1. Created the `tulonggis` database and owner/application roles.
2. Implemented the approved Activity Management tables and constraints.
3. Implemented unique/lower-name indexes, status/deadline indexes, audit indexes, and
   the exactly-one initial status history index.
4. Implemented yearly `ACT-YYYY-NNNN` reference generation with an atomic counter.
5. Implemented exactly-one initial status history verification, session-required checks,
   terminal-state guards, reference immutability, lookup-active validation, append-only
   history/audit protection, and updated-at triggers.
6. Seeded four provisional categories and six provisional organizing offices.
7. Applied least-privilege grants to `tulonggis_app`.
8. Added `config/database.php` (local secret, ignored), `config/database.example.php`,
   `includes/db.php`, and verification tooling.
9. Passed SQL verification (`database/verify_stage1.sql`) and PHP verification
   (`scripts/verify_stage1.php`).

Commands are documented in `database/README.md`.

## 3. Mandatory DBA Capstone Requirements

These seven requirements are **mandatory thesis panelist deliverables**, not optional or
future recommendations. Stage 1 only partially covers roles/grants, triggers, and
functions. All database objects (synthetic scale dataset, indexes, stored procedures,
functions, and triggers) must align with and support actual TulongGIS operations rather
than unrelated demonstration routines.

| # | Requirement | Audit status (2026-12-13) | Planned phase |
|---|---|---|---|
| 1 | Generate 1,000,000+ realistic relational records with `generate_series()` | Not started; blocked on Stage 4/5 tables to preserve `ACT-YYYY-NNNN` (9,999/yr cap) | DBA Phase 2 |
| 2 | Create operational indexes and optimize queries with `EXPLAIN ANALYZE` | 36 Stage 1 indexes exist; no `EXPLAIN (ANALYZE, BUFFERS)` benchmarks or search/workload indexes yet | DBA Phase 3 |
| 3 | PostgreSQL stored functions and stored procedures for real operations | 13 functions (`prokind = 'f'`); 0 procedures (`prokind = 'p'`); `GRANT EXECUTE` pending | DBA Phase 1B & Phase 2 |
| 4 | Roles, grants, and least privilege | `tulonggis_owner`/`tulonggis_app` implemented; `tulonggis_replicator`, monitoring/read-only roles, and Stage 4/5 grants pending | DBA Phase 1A, 1B & Phase 2 |
| 5 | PostgreSQL triggers (integrity, auditing, automation) | 18 integrity/guard triggers implemented; automated DB audit triggers and Stage 4/5 workflow triggers pending | DBA Phase 1B & Phase 2 |
| 6 | Physical streaming replication | Not started (`wal_level = replica` and `data_checksums = on` ready; no standby/role/`pg_hba.conf`) | DBA Phase 1A |
| 7 | Replication monitoring, primary failure handling, standby promotion, recovery | Not started (`data_checksums = on` supports `pg_rewind`; monitoring/failover/recovery pending) | DBA Phase 1A |

## 4. Remaining Application Phases

1. **Stage 2 — Authentication (complete):** staff login/logout, configurable idle
   timeout, first-login/self-service password change, initial administrator CLI, CSRF,
   route protection, and role-based authorization.
2. **Stage 3 — Activity persistence:** replace demonstration data with queries, create/
   edit/status transactions, poster upload/replacement/serving, and audit writes.
3. **Stage 4 — Registration:** resident/registration tables, references, capacity,
   deadline/capacity closure, walk-ins, and approval decisions.
4. **Stage 5 — Attendance and documentation:** attendance records and post-activity
   accomplishment/photos, subject to privacy rules.
5. **DBA Phases 1–3:** dependency-aware execution of replication/failover, operational
   procedures/roles/audit triggers, 1M+ relational dataset, and `EXPLAIN ANALYZE` query
   optimization (detailed in Section 4A).

## 4A. Dependency-Aware DBA Phase Breakdown & Sequencing

### Phase Overview and Parallelism

- **Independent of Stage 3 and Stage 4/5 tables (can be prepared/executed in parallel):**
  - **DBA Phase 1A — Physical Streaming Replication & Recovery (Requirements 6 & 7):**
    - *Preparation (documentation & runbooks only):* define the dedicated
      `tulonggis_replicator` role (`LOGIN REPLICATION`, no table access), `pg_hba.conf`
      rules (`scram-sha-256`), physical replication slot, `pg_basebackup -R` standby
      initialization (e.g., separate data directory and port `5433` on Windows or separate
      lab host), replication monitoring queries (`pg_stat_replication`,
      `pg_stat_wal_receiver`, `pg_wal_lsn_diff`), primary failure simulation, standby
      promotion (`pg_ctl promote` / `pg_promote()`), application cutover
      (`config/database.php`), `pg_rewind` failback (supported by `data_checksums = on`),
      and `pg_dump`/`pg_basebackup` backup/restore procedures.
    - *Execution guardrail:* Do **not** modify active `postgresql.conf`/`pg_hba.conf`,
      restart PostgreSQL services, create a standby cluster, promote a server, or alter
      `config/database.php` without separate explicit authorization.
  - **DBA Phase 1B — Roles, Operational Stored Routines & Audit Trigger Foundations (Requirements 3, 4, 5 — Non-Stage-3 Scope):**
    - Add least-privilege supporting roles (e.g., `tulonggis_readonly` / `pg_monitor`
      membership) without altering Stage 3 PHP code or existing Stage 1 SQL migrations.
    - Design and implement operational PostgreSQL functions (`CREATE FUNCTION`) and
      stored procedures (`CREATE PROCEDURE`) serving real TulongGIS needs (such as capacity
      availability checks, dashboard/operational reporting summaries, and audit-safe
      helpers) with explicit `GRANT EXECUTE ... TO tulonggis_app` (required because
      `database/05_privileges.sql` revokes `PUBLIC` execute on all functions). Avoid
      unrelated demonstration-only routines.
    - Design automated DB-level audit triggers (e.g., auditing `staff_users` role or
      `is_active` mutations via session context with fallback to `current_user`).
    - **Verification preservation rule:** Keep `scripts/verify_stage1.php` and its
      hardcoded 18-trigger baseline untouched; verify new DBA objects using separate
      additive DBA verification scripts (`verify_dba_*.sql` / `scripts/verify_dba_*.php`).
- **Dependent on Stage 4/5 tables (`residents`, `registrations`, `attendance`):**
  - **DBA Phase 2 — Stage 4/5 Schema Integration & 1,000,000+ Relational Dataset (Requirement 1 + completion of Requirements 3, 4, 5):**
    - Extend the schema with approved Stage 4/5 tables (`residents`, `registrations`,
      `attendance`, plus `identity_documents` / `activity_documentation` as approved).
    - Implement operational stored procedures and triggers for real application workflows:
      registration submission (`sp_submit_registration` with row-level capacity locking),
      coordinator approval/rejection (`sp_decide_registration` with audit logging),
      attendance recording (`sp_record_attendance`), capacity/deadline auto-close
      enforcement triggers, registration reference generation, and explicit least-privilege
      grants on the new tables/routines for `tulonggis_app`.
    - **Proposed 1,000,000+ Relational Dataset Strategy (do not execute until authorized):**
      - Preserve the `ACT-YYYY-NNNN` format and its 9,999/year limit
        (`chk_activity_reference_counters_last_number` in `database/01_tables.sql`) by
        generating ~3,000 realistic `activities` across categories, offices, and statuses.
      - Respect `DEFERRABLE INITIALLY DEFERRED` constraint triggers
        (`trg_10_activity_initial_history_check`, `trg_11_activity_requires_session`) and
        `trg_00_session_terminal_guard` by inserting `activities` as `draft`/`published`
        alongside their `activity_sessions` (~7,500 rows) and initial `NULL → status`
        `activity_status_history` rows (~6,500 rows total with transitions) in the same
        transaction before transitioning terminal rows to `cancelled`/`completed`.
      - Fan out relationally across ~25,000 `residents` → ~850,000 `registrations`
        (~250–350 per non-draft activity across attendee/volunteer types and
        `pending`/`approved`/`rejected` statuses) → ~550,000 `attendance` records
        (`Present`/`Absent` on approved registrations) → ~150,000–200,000 `audit_logs`
        rows (plus ~30 `staff_users`), yielding ~1.55M–1.60M linked rows via
        `generate_series()`.
  - **DBA Phase 3 — Operational Indexing & `EXPLAIN ANALYZE` Query Optimization (Requirement 2):**
    - Run `ANALYZE` on the 1M+ dataset and benchmark real TulongGIS queries (activity
      search using `ILIKE '%...%'`, dashboard overview aggregations, pending registration
      queues, capacity checks, resident participation history, and filtered audit logs)
      before and after adding targeted indexes (`pg_trgm` GIN or `tsvector` GIN, partial
      indexes such as `WHERE status = 'published'` and `WHERE status = 'pending'`,
      composite indexes on `registrations(activity_id, status, participation_type)` and
      `registrations(resident_id, activity_id)`, and JSONB GIN on `audit_logs.details`).

### Privilege & Environment Requirements

- **Elevated Windows Administrator session:** Required for Windows service control
  (`Get-Service`/restart), editing `postgresql.conf`/`pg_hba.conf`, and running
  `pg_basebackup`, `initdb`, `pg_ctl promote`, and `pg_rewind`.
- **PostgreSQL superuser (`postgres`):** Required for creating `tulonggis_replicator` /
  `tulonggis_readonly`, `CREATE EXTENSION pg_trgm`, creating physical replication slots,
  calling `pg_promote()`, and managing bulk cleanup/resets across protected tables.
- **Schema owner (`SET ROLE tulonggis_owner`):** Used for schema DDL, functions,
  procedures, triggers, and grants (`tulonggis_owner` is `NOLOGIN`).
- **Application role (`tulonggis_app`):** Runs `EXPLAIN (ANALYZE, BUFFERS)` on `SELECT`
  queries and executes explicitly granted operational functions/procedures.

### Risks and Precautions

- **Stage 1 baseline regression:** Never add triggers or alter Stage 1 privileges in a way
  that invalidates `scripts/verify_stage1.php`; keep Stage 1 verification intact and add
  separate DBA verification scripts.
- **Scale-test data isolation:** Because `tulonggis_app` cannot delete activities or audit
  rows, take a clean pre-load backup (`pg_dump`/`pg_basebackup`) or use a reproducible
  benchmark cycle with a documented restore step before returning to clean prototype state.
- **Replication timeline & WAL retention:** Standby promotion increments the WAL timeline;
  use `pg_rewind` (enabled by `data_checksums = on`) or a fresh `pg_basebackup` when
  rebuilding the former primary, and use a physical replication slot so WAL is retained.

## 5. Dependencies

- Stage 2 authentication, Stage 3 activity repository/service work, and Stage 4 activity UI
  integration are complete; poster upload, registration/resident DBA tables, and their
  approvals remain pending.
- Official category/office lists and remaining policy decisions.
- Registration Management approval (`residents`, `registrations`, `attendance` tables)
  before DBA Phase 2 1M+ relational dataset generation and DBA Phase 3 query optimization.
- Elevated Windows Administrator and PostgreSQL superuser (`postgres`) access plus separate
  lab instance/server setup and explicit authorization before executing DBA Phase 1A live
  replication changes.
- Separate additive DBA verification scripts so `scripts/verify_stage1.php` remains an
  unchanged Stage 1 baseline check.

## 6. Original Plan (Preserved)

1. Finalize conceptual schema and relationships — Pending clarification.
2. Define tables, columns, types, keys, and constraints — Pending clarification.
3. Define reference data (categories, organizing offices) — Pending clarification.
4. Define identity document storage strategy and apply the barangay-approved retention
   policy (30-day deletion is provisional) — Pending clarification.
5. Implement PDO connection and data access layer.
6. Implement seed data for development.
7. Implement audit log storage.
8. Define backup and restore procedure.
9. Implement replication only if required (see `REPLICATION_SETUP.md`).

Original dependencies were the approved dashboard UI, approved detailed schema, and
backend phase approval. Original out-of-scope note: all database work was deferred until
the UI prototype was approved and the backend phase began. That deferral ended with the
approved Stage 1 database foundation.
