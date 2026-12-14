# TulongGIS — Development Plan

## Goal
Deliver a polished working prototype of TulongGIS within approximately one week,
working incrementally, screen by screen, with plain PHP and an organized modular structure.

## Principles
- Build screen by screen; do not implement the entire system at once.
- Establish and approve the dashboard visual design before implementing other screens.
- Keep application UI-only until the design is approved.
- Maintain documentation in `docs/` throughout development.

## Phases

### Phase 1 — Coordinator Dashboard UI (complete)
- Built the Coordinator Dashboard UI with sidebar navigation, top header, overview
  statistics, upcoming activities, pending registrations, attendance summary
  (Chart.js), and recent system activity.
- Civic Ledger visual baseline approved on 2026-12-11.
- Fictional sample data, clearly labeled as demonstration data.
- No backend, no database, no authentication.
- Deliverable: approved dashboard design baseline.

### Phase 2 — Activity Management UI (complete)
- Activity listing with search and filters; create and edit forms; activity details;
  publish, postpone, cancel, and complete actions.
- The approved Civic Ledger layout is retained. Activity pages now use live PostgreSQL
  records through the Stage 3 service; the dashboard still uses demonstration sample data.
- Forms validate in the browser and on the server, use CSRF, and support repeatable sessions.
- Poster uploads and official lookup lists remain deferred.

### Stage 1 — Database foundation (complete)
- PostgreSQL 18.6 database `tulonggis`, roles, Activity Management schema, indexes,
  functions, triggers, provisional lookup seeds, and least-privilege grants implemented.
- PDO helper `includes/db.php` and local configuration outside `public/` added.
- SQL and PHP verification passed; all test data rolled back.
- Authentication and page-level persistence not started.
- Setup and verification: `database/README.md`.

### Stage 2 — Authentication (complete)
- Staff login/logout, individual accounts, first-login/self-service password change,
  configurable 30-minute idle timeout, CSRF protection, and route protection implemented.
- Administrator inherits Coordinator permissions; management routes require staff access.
- Initial administrator is created through `scripts/create_initial_admin.php`.
- Guests may view published activities only. Staff-account administration screens are not
  included.

### Stage 3 — Activity repository/service layer (complete)
- Repository/service layer complete: lookups, activity create/edit, sessions, status
  transitions, history, and audit writes.
- Verification passed; test data rolled back.

### Stage 4 — Activity UI integration (complete)
- Listing, details, create, edit, and status actions connected to the service.
- Guests see published activities only; staff management requires CSRF and
  `manage_activities`.
- New activities start as drafts; status changes use the approved transition matrix.
- Repeatable sessions, validation-error rendering, flash messages, and terminal read-only
  behavior implemented. Poster uploads remain deferred.

### Phase 3 — Backend and Database (current)
- Next: poster upload/replacement and the remaining workflows (registration, approval,
  attendance, documentation, audit).
- Registration auto-closes at the deadline or when capacity is reached; no waitlist.
- DBA capstone phases still required: 1M+ records, `EXPLAIN ANALYZE`, stored procedures,
  physical streaming replication, monitoring, failover/promotion, and recovery.
- Detailed plan: **Pending clarification**.

### Phase 4 — Hardening and Review
- Security review (private identity documents, no download, audit logging).
- Testing and refinement.
- Details: **Pending clarification**.

## Current Status
The approved Civic Ledger dashboard is implemented. Stage 1 database foundation,
Stage 2 authentication, Stage 3 activity repository/service, and Stage 4 activity UI
integration are complete and verified. The dashboard still uses demonstration sample data.
Poster upload, registration/resident data, attendance, documentation, and the remaining
backend workflows are not implemented.
