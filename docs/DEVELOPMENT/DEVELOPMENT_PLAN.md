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

### Phase 2 — Activity Management UI (complete preview)
- **Implemented:** activity listing with search and filters; create and edit forms;
  activity details; preview-only publish, postpone, cancel, and complete actions.
- Uses fictional activity data in `includes/data/activities-data.php`.
- Forms validate in the browser and show a local review dialog; nothing is saved,
  uploaded, or sent to a backend.
- The approved dashboard remains intact; Activities is now a functional navigation link.
- Exact activity status transitions, official categories/offices, poster upload limits,
  and schedule/timezone rules remain **Pending clarification**.
- Remaining Coordinator screens after this phase: **Pending clarification**.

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

### Phase 3 — Backend and Database (current)
- Stage 3 next: activity persistence, poster upload/replacement, and audit writes.
- Implement workflows (registration, approval, attendance, documentation, audit).
- Registration auto-closes at the deadline or when capacity is reached; no waitlist.
- DBA capstone phases still required: 1M+ records, `EXPLAIN ANALYZE`, stored procedures,
  physical streaming replication, monitoring, failover/promotion, and recovery.
- Detailed plan: **Pending clarification**.

### Phase 4 — Hardening and Review
- Security review (private identity documents, no download, audit logging).
- Testing and refinement.
- Details: **Pending clarification**.

## Current Status
Phase 2 UI is implemented as a preview-only prototype. Stage 1 database foundation and
Stage 2 authentication are implemented and verified. Activity persistence has not been
implemented; activity pages still use demonstration data.
