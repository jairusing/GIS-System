# TulongGIS — DBA Implementation Plan

> Status: **Stage 1 implemented (2026-12-12); Stage 2 authentication implemented
> (2026-12-13).** Activity persistence and the remaining application/DBA phases are
> pending. The original plan is preserved at the end.

## 1. Current State

- Database `tulonggis` exists on PostgreSQL 18.6.
- Roles `tulonggis_owner` (no login) and `tulonggis_app` (login, least privilege) exist.
- Activity Management schema is implemented with nine tables, indexes, functions,
  triggers, provisional reference data, and grants.
- PDO connection helper `includes/db.php` exists and enforces `Asia/Manila`.
- Apache deny rules protect `config/`, `includes/`, `database/`, `scripts/`, `docs/`, and
  `backups/` from direct HTTP access.
- Activity pages still use demonstration data; no activity workflow is persisted yet.
- Stage 2 staff authentication, password change, logout, timeout, CSRF, route protection,
  and role checks are implemented. Staff authentication uses `staff_users`; initial-admin
  bootstrap is CLI-only.
- No staff administration UI, registration/resident tables, identity documents,
  attendance, documentation photos, backup automation, or replication.
- Stage 1 verification rolled all test data back; later auth verification left one
  Administrator and authentication audit events.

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

These are mandatory, not optional. Stage 1 only partially covers roles/grants, triggers,
and functions.

| # | Requirement | Stage 1 status | Planned phase |
|---|---|---|---|
| 1 | Generate 1,000,000+ related records with `generate_series()` | Not started | DBA Phase 1 |
| 2 | Create indexes and optimize queries with `EXPLAIN ANALYZE` | Basic indexes only | DBA Phase 1 |
| 3 | PostgreSQL stored functions and stored procedures | Functions implemented; procedures pending | DBA Phase 2 |
| 4 | Roles, grants, and least privilege | App/owner roles and grants implemented; full demonstration pending | DBA Phase 2 |
| 5 | PostgreSQL triggers | Integrity/business-rule triggers implemented; full demonstration pending | DBA Phase 2 |
| 6 | Physical streaming replication | Not started | DBA Phase 3 |
| 7 | Replication monitoring, primary failure handling, standby promotion, recovery | Not started | DBA Phase 3 |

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
5. **DBA Phases 1–3:** scale dataset, query optimization, stored procedures, full
   trigger/role demonstration, physical streaming replication, monitoring, failover,
   promotion, and recovery.

## 5. Dependencies

- Stage 2 authentication is complete; Stage 3 approval is required before persistence work.
- Official category/office lists and remaining policy decisions.
- Registration Management approval before resident/registration tables.
- Separate lab/servers for physical streaming replication.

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
