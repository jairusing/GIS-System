# TulongGIS — DBA Requirements

> Status (2026-12-12): **Stage 1 database foundation implemented.** Authentication,
> registration, and the remaining DBA phases are pending. The original requirement
> capture below is preserved.

## 1. Database Engine
- PostgreSQL, accessed via PDO.
- Implemented server version: **PostgreSQL 18.6**.

## 2. Data Ownership and Sharing
- Activities are shared across all Coordinators; any Coordinator can manage any activity.
- No per-Coordinator ownership restriction on activities.

## 3. Residents and Registrations
- Residents do not have accounts in the initial prototype.
- Required resident data: full name and contact number.
- Purok/address is optional.
- Age is collected only when necessary for an activity.
- No email is collected in the initial prototype.
- Registrations receive a unique reference number.
- Registration status: pending/approved/rejected (approval is manual by Coordinators).
- Coordinators can encode walk-in registrations.

## 4. Capacities
- Attendee capacity and volunteer capacity are configured separately per activity.
- Participation type per activity: attendees, volunteers, or both.
- Registration closes automatically when capacity is reached or the deadline passes,
  whichever comes first. There is no waitlist in the initial prototype.

## 5. Identity Documents
- Uploaded only when an activity requires proof of identity.
- Private; viewable only by authorized staff.
- **No download feature.**
- Storage approach (filesystem vs. database): **Pending clarification**.
- Provisional recommendation: delete 30 days after the registration decision, subject to the
  barangay's approved retention policy. **Not yet confirmed.**

## 6. Attendance
- Recorded manually as Present or Absent.
- One attendance record per registration (conceptual).

## 7. Documentation
- Completed activities may have an accomplishment summary and uploaded photos.
- Photos can be flagged public or private per Coordinator decision.

## 8. Resident History
- Resident records maintain participation and volunteer history across activities.

## 9. Audit
- Important staff actions are recorded in audit logs.
- Exact events and retention: **Pending clarification**.

## 10. Non-Functional Data Requirements
- Data integrity across related records (activities, registrations, attendance, documentation).
- Privacy of identity documents and private photos.
- Traceability of important staff actions.

## 11. Pending Clarification
> Stage 1 resolved the Activity Management schema, activity reference format, status
> enumeration/transitions, and provisional lookup seeds. Items below remain for the full
> system, registration workflow, or later DBA phases.
- Full schema, normalization level, and naming conventions.
- Reference data for categories and organizing offices.
- Reference number format (generation is confirmed).
- Identity document storage approach.
- Barangay-approved identity-document retention policy (30-day deletion is provisional).
- Backup and restore strategy.
- Replication requirement (see `REPLICATION_SETUP.md`).
- Data retention and deletion policy.

## 12. Mandatory DBA Capstone Requirements (Confirmed)

The following requirements come from the DBA project requirements. They are
**mandatory, not optional**, and must be completed and demonstrated before final
DBA acceptance. Stage 1 does not complete all of them.

1. **Large relational dataset:** generate at least 1,000,000 related records using
   PostgreSQL `generate_series()` for performance and scale testing.
2. **Indexes and query optimization:** create appropriate indexes and demonstrate
   query plans/optimization using `EXPLAIN ANALYZE`.
3. **Stored functions and procedures:** implement PostgreSQL stored functions and
   stored procedures for database logic.
4. **Roles, grants, and least privilege:** implement database roles and grants with
   least-privilege access for the application.
5. **Triggers:** implement PostgreSQL triggers for integrity and business rules.
6. **Physical streaming replication:** implement actual physical streaming
   replication between primary and standby servers.
7. **Replication operations and recovery:** implement replication monitoring,
   primary failure handling, standby promotion, and restoration/recovery.

Stage 1 provides a partial foundation for items 3, 4, and 5: reference and integrity
functions, two database roles with least-privilege grants, and integrity/business-rule
triggers. The remaining items and the full demonstration of items 3–5 are later DBA
phases.

## 13. Stage 1 Implementation Status (2026-12-12)

- Implemented database: `tulonggis`.
- Implemented owner role: `tulonggis_owner` (no login).
- Implemented application role: `tulonggis_app` (login, least privilege).
- Implemented tables: `staff_users`, `activity_categories`, `organizing_offices`,
  `activity_reference_counters`, `activities`, `activity_sessions`,
  `activity_status_history`, `audit_logs`, and `activity_posters`.
- Implemented yearly activity references, exactly-one initial status history,
  terminal-state guards, session-required checks, append-only history/audit protection,
  lookup-active validation, and audit actor `RESTRICT`.
- Provisional categories: Environment, Health, Community, Sports.
- Provisional offices: Barangay Environment Office, Barangay Health Center, Municipal
  Agriculture Office, Barangay Maintenance Team, Sangguniang Kabataan, Barangay Council.
- Deferred: authentication, registration/resident tables, lookup/staff administration,
  identity documents, attendance, documentation photos, full schema, and the remaining
  mandatory DBA phases.

## 14. Stage 2 Authentication Status (2026-12-13)

- Implemented application staff authentication against `staff_users`.
- Login/logout, first-login/self-service password change, configurable idle timeout,
  CSRF protection, session-ID regeneration, route guards, and role checks are complete.
- Administrator inherits Coordinator permissions; initial-admin bootstrap is CLI-only.
- Guest access is limited to published activities; the activity pages remain demonstration
  data until the Stage 3 repository/service layer is connected to the UI.
- Still deferred: staff administration UI, UI integration, poster upload, registration/resident
  tables, identity documents, attendance, documentation, and the remaining DBA phases.

## 15. Stage 3 Activity Repository/Service Status (2026-12-14)

- Implemented `includes/activity-repository.php` and `includes/activity-service.php`.
- Activity creation, editing, sessions, status transitions, history, and audit writes now use
  prepared PDO statements against the Stage 1 schema.
- Service validation, authorization, transactions/savepoints, inactive-lookup rules, and
  terminal-state guards are implemented and verified with 71 checks; test data was rolled back.
- No schema, trigger, or grant changes were required.
- The activity UI is connected to the service (Stage 4); listing, details, create, edit, and
  approved status actions persist to PostgreSQL. Poster upload remains deferred.
