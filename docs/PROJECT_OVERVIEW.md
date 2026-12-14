# TulongGIS — Project Overview

## 1. Project Name
**TulongGIS** — Community Activity Management and Volunteer Coordination System for Barangay Balele.

## 2. Purpose
TulongGIS is a centralized web application for managing community activities, resident
registrations, volunteers, attendance, and activity documentation within Barangay Balele.

It exists to give barangay staff a single, organized system for:
- Planning and publishing community activities.
- Accepting and approving resident registrations.
- Coordinating attendees and volunteers.
- Recording attendance.
- Keeping activity documentation (accomplishment summaries and photos).
- Maintaining participation and volunteer history.
- Keeping an audit trail of staff actions.

## 3. Scope
### In scope
- Community activity management (create, publish, edit, postpone, cancel, complete).
- Resident registration without accounts.
- Separate attendee and volunteer capacities.
- Automatic closing of registration at the deadline or when capacity is reached (no waitlist).
- Manual approval or rejection of registrations.
- Unique registration reference numbers.
- Walk-in registration encoding by Coordinators.
- Manual attendance recording (Present / Absent).
- Activity documentation (accomplishment summary + photos, public or private).
- Resident participation and volunteer history across activities.
- Audit logs of important staff actions.
- Individual staff accounts.

### Out of scope (explicitly)
- TulongGIS is **not** intended to be a complete barangay information system.
- AI-assisted volunteer matching is a future enhancement and is **not** part of the initial prototype.
- Backend and database implementation are **not** part of the current initial UI phase.

## 4. Target Users
- **Administrator** — full Coordinator permissions plus staff account management and system settings.
- **Coordinator** — manages activities, registrations, attendance, documentation, and reports.
- **Guest** — public visitor who can browse published activities and register without an account.

Residents do not need accounts in the initial prototype.

## 5. Key System Decisions
- Activities are shared across all Coordinators; any Coordinator can manage any activity.
- Activities can accept attendees, volunteers, or both.
- Attendee and volunteer capacities are configured separately.
- Registration closes automatically at the registration deadline or when capacity is reached;
  there is no waitlist in the initial prototype.
- Residents register through a short form without logging in.
- Required resident information: full name and contact number. Purok/address is optional.
  Age is collected only when necessary for an activity. No email is collected in the initial
  prototype.
- Residents may upload proof of identity when an activity requires it.
- Identity documents are private and viewable only by authorized staff; there is **no download feature**.
- Coordinators manually approve or reject registrations.
- Residents receive a unique registration reference number.
- Coordinators can manually encode walk-in registrations.
- Attendance is recorded manually as Present or Absent.
- Completed activities can have an accomplishment summary and uploaded photos.
- Coordinators decide whether activity documentation photos are public or private.
- Resident records maintain participation and volunteer history across activities.
- Audit logs record important staff actions.
- Individual staff accounts are required, even when staff share computers.

### Provisional recommendation (not yet confirmed)
- Identity documents are deleted 30 days after the registration decision, subject to the
  barangay's approved retention policy.

## 6. Current Phase
**Activity Management UI live with PostgreSQL; Stage 1 database foundation, Stage 2
authentication, Stage 3 activity repository/service, and Stage 4 UI integration complete.**

- The Civic Ledger Coordinator Dashboard design is approved.
- Activity listing, create, edit, details, and approved status actions are implemented.
- Search and filters operate on live records; create/edit use browser and server validation.
- PostgreSQL 18.6 database `tulonggis`, roles, Activity Management schema, triggers, and
  least-privilege grants are implemented and verified.
- Staff login, first-login password change, logout, idle timeout, CSRF, route protection,
  and role checks are implemented. Guests see published activities only.
- Activity creation, editing, session synchronization, status transitions, history, and audit
  writes are implemented in the Stage 3 repository/service layer and verified.
- The activity UI is connected to the service. The dashboard still uses demonstration sample
  data. Registration/resident data, file upload, and staff-account administration screens are
  not implemented.
- Activity statuses/transitions are confirmed and enforced in PostgreSQL and the service;
  official categories/offices and remaining screen scope remain pending clarification.

## 7. Documentation Convention
- All approved requirements and decisions are recorded in `docs/`.
- Three statuses are preserved: **Confirmed**, **Provisional recommendation**, and
  **Pending clarification** (genuinely undecided).
- Future recommendations are kept separate from prototype scope
  (see `FUTURE_RECOMMENDATIONS.md`).

## 8. Status
Activity Management UI — **live and verified**.
Stage 1 (database foundation) — **complete / verified**.
Stage 2 (authentication and authorization) — **complete / verified**.
Stage 3 (activity repository/service layer) — **complete / verified**.
Stage 4 (activity UI integration) — **complete / verified; awaiting review**.
The approved dashboard remains the visual baseline. Stage 5 is the next stage.
