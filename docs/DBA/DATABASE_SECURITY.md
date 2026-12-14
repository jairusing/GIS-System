# TulongGIS — Database Security

> Applies to the implemented Stage 1 PostgreSQL 18.6 database, Stage 2 application
> authentication, and Stage 3 activity repository/service layer. Later DBA phases are not
> yet implemented.

## 1. Privacy Requirements
- Identity documents are private and viewable only by authorized staff.
- Identity documents have **no download feature**.
- Activity documentation photos may be public or private, at Coordinator discretion.
- Coordinators must not access private voter/identity data beyond authorized scope.
- Provisional recommendation: identity documents are deleted 30 days after the registration
  decision, subject to the barangay's approved retention policy. **Not yet confirmed.**

## 2. Access Control
- Individual staff accounts are required, even when staff share computers.
- Two staff roles: Administrator and Coordinator.
- Stage 1 database roles:
  - `tulonggis_owner` — non-login owner of schema objects and `SECURITY DEFINER` functions.
  - `tulonggis_app` — login used by the application; least-privilege grants only.
- Application-level authorization is required in addition to database credentials;
  database grants are a backstop, not the full authorization model.
- Stage 2 implements staff login, first-login password change, logout, idle timeout,
  CSRF protection, sessions, route protection, and Administrator/Coordinator checks.
- Stage 3 service operations require `manage_activities` authorization and use the explicit
  staff actor for history and audit writes. Stage 4 activity pages call these service
  operations; they do not write activity data directly.
- Administrator permissions include Coordinator permissions; administrative permissions
  are reserved for the Administrator role.
- Password hashes use PHP `password_hash()`/`password_verify()`; temporary bootstrap
  passwords must be changed at first sign-in.

## 3. Least Privilege (Stage 1 implemented)
- `tulonggis_app` can read staff/lookups/activities and create/update activities.
- It can insert/update/delete sessions and posters, and append status history/audit logs.
- Column-level staff update is limited to `last_login_at`, `password_hash`,
  `password_changed_at`, `must_change_password`, and `updated_at`.
- The application cannot update staff `role` or `is_active`, delete activities, update/
  delete history or audit rows, access/write the reference counter, create schema objects,
  or directly execute the reference helper.
- `tulonggis_owner` has no login and is used only for migrations and `SECURITY DEFINER`
  function execution.
- Administrative/schema operations remain separated from application operations.

## 4. Audit (Stage 1 implemented; Stage 2/3 use audit events)
- Important staff actions are written to `audit_logs` with actor ID, actor username
  snapshot, action, entity, JSONB details, and timestamp.
- Stage 2 records `login.success`, `logout`, `password.change`, and
  `staff.bootstrap_initial_admin`. Audit write failures are logged but do not block auth.
- Stage 3 records `activity.created`, `activity.updated`, and `activity.status_changed`.
  Activity operations are transactional with audit writes.
- `audit_logs` and `activity_status_history` are protected by append-only triggers and
  deny application `UPDATE`/`DELETE`.
- Audit actor foreign key uses `RESTRICT`; staff are deactivated rather than deleted.
- Audit retention, visibility, and reporting are **pending clarification**.

## 5. Credential and Secret Handling
- Database credentials are not committed to source control.
- Local configuration is stored outside `public/` in `config/database.php`; the example
  file is `config/database.example.php`.
- The application must never print or log the database password.
- `.gitignore` excludes the local configuration file.
- Apache deny rules in `config/`, `includes/`, `database/`, `scripts/`, `docs/`, and
  `backups/` return 403 for direct HTTP requests, including the credential file.

## 6. Pending Clarification
- Encryption at rest / in transit requirements.
- Identity document storage location and protection.
- Barangay-approved identity-document retention policy.
- Audit log retention and access controls.
- Backup security.
- Replication security, monitoring, failover, and recovery controls (mandatory DBA Phase 3).
- Security review checkpoints.
