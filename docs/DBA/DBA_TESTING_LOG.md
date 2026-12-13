# TulongGIS — DBA Testing Log

> Status: **Stage 1 verified (2026-12-12).** Replication/failover and later DBA
> phases are pending.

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

## Planned Database Tests (future)
- Schema integrity and constraint verification — **Stage 1 passed.**
- Relationship and foreign key validation — **Stage 1 passed for activity foundation.**
- Privacy checks: identity documents private, no download — Pending implementation.
- Audit log write verification — **Stage 1 append-only and write checks passed.**
- Backup and restore verification — Pending clarification.
- Replication verification — Pending DBA Phase 3 (mandatory).
- Identity-document deletion after retention period (30-day proposal) — Pending clarification.
- 1,000,000+ generated records and `EXPLAIN ANALYZE` optimization — Pending DBA Phase 1.
- Stored procedures and full trigger/role demonstration — Pending DBA Phase 2.
- Physical streaming replication, monitoring, failover, promotion, recovery — Pending DBA Phase 3.
