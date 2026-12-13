# TulongGIS — Replication Setup

> Status: **Mandatory DBA Phase 3, not yet implemented.** The Stage 1 database exists,
> but physical streaming replication and failover/recovery are pending.

## 1. Requirement Status
Physical streaming replication is a **mandatory DBA capstone requirement**, not an optional
future enhancement. It must be implemented and demonstrated in DBA Phase 3.

Required demonstrations:
- Physical streaming replication from a primary to a standby server.
- Replication monitoring and lag visibility.
- Primary failure detection.
- Standby promotion.
- Application/service recovery after promotion.
- Restoration/recovery procedure and verification.

## 2. Scope to Implement
- PostgreSQL physical streaming replication using a dedicated replication role.
- Separate primary and standby servers/lab environment.
- `pg_hba.conf` replication access restricted to the standby.
- Monitoring queries/commands for replication status and lag.
- Documented promotion and failback/rebuild steps.
- Backup/restore verification supporting recovery.

## 3. Security
- Replication connections must use a dedicated role with replication privilege only.
- Do not reuse `tulonggis_app` or `tulonggis_owner` for replication.
- Restrict replication access by host and require scram-sha-256 or stronger.
- Store replication credentials outside source control and do not log them.

## 4. Current Disposition
- No replication configured yet.
- Stage 1 database and roles are ready for later replication setup.
- Deferred to DBA Phase 3 after the application foundation is stable.

## 5. Historical Note
This document previously stated that replication was not an approved requirement and that
no database existed. That status is superseded: the Stage 1 database exists, and physical
streaming replication is now mandatory under the DBA project requirements.
