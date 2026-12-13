# TulongGIS — Database Design

> Status (2026-12-12): **Stage 1 Activity Management schema implemented** in PostgreSQL
> 18.6. Registration/resident, identity, attendance, documentation, and later DBA phases
> remain conceptual/pending. The original conceptual design is preserved below.

## 0. Implemented Stage 1 Schema
The following tables are implemented in `database/01_tables.sql` with indexes,
constraints, functions, and triggers:

- `staff_users` — staff accounts, roles, activation, password-change state.
- `activity_categories`, `organizing_offices` — provisional active/inactive lookups.
- `activity_reference_counters` — yearly atomic `ACT-YYYY-NNNN` counters.
- `activities` — activity record, status, participation/capacity fields, audit actors.
- `activity_sessions` — required schedule rows; at least one per activity.
- `activity_status_history` — append-only transitions; exactly one initial row.
- `audit_logs` — append-only staff action audit with actor snapshot.
- `activity_posters` — one poster per activity; file metadata only.

No resident, registration, identity-document, attendance, or documentation tables exist
yet. Registration counts must therefore display as `0` until those tables are designed.

## 1. Database Engine
- PostgreSQL 18.6, accessed through PDO.

## 2. Conceptual Entities (derived from approved context)
The following entities are implied by approved requirements. Their exact columns,
types, keys, and constraints are **Pending clarification**.

- **Staff Account** — individual staff accounts; role (Administrator / Coordinator).
- **Activity** — title, description, category, organizing office, schedule, location,
  participation type, attendee capacity, volunteer capacity, registration deadline,
  optional poster, status (draft/published/postponed/cancelled/completed).
- **Resident** — full name, contact number, optional purok/address, age only when necessary
  for an activity; no email in the initial prototype.
- **Registration** — links resident to activity; participation as attendee and/or volunteer;
  status (pending/approved/rejected); unique reference number; walk-in flag. Registration is
  accepted only while the activity is open; there is no waitlist.
- **Identity Document** — uploaded proof of identity tied to a registration/resident;
  private; view-only for authorized staff; no download. Provisional recommendation: delete
  30 days after the registration decision, subject to the barangay's retention policy.
- **Attendance** — per registration, Present or Absent.
- **Activity Documentation** — accomplishment summary and photos; public/private flag.
- **Audit Log** — record of important staff actions.

## 3. Known Constraints and Rules
- Attendee and volunteer capacities are separate.
- Residents have no accounts; registrations are account-less.
- Registration closes automatically at the deadline or when capacity is reached.
- There is no waitlist in the initial prototype.
- Registration reference numbers are unique.
- Identity documents are private, view-only for authorized staff, and have no download capability.
- Any Coordinator can manage any activity (no per-activity ownership restriction).

## 4. Relationships (conceptual)
- Activity has many Registrations.
- Resident has many Registrations (across activities) → participation/volunteer history.
- Registration has one Attendance record.
- Activity has many Documentation entries (photos).
- Registration may have an Identity Document.
- Staff Account produces many Audit Log entries.

## 5. Pending Clarification (genuinely undecided)
> Stage 1 resolved the Activity Management subset: table/column/type/key design,
> naming conventions, reference format, and provisional lookups. The items below remain
> pending for the full system and later phases.
- Full schema, column definitions, data types, indexes, constraints.
- Primary/foreign key strategy and naming conventions.
- Category and organizing office reference data.
- Reference number format (generation is confirmed).
- Audit log fields and retention.
- Identity document storage approach (filesystem vs. database).
- Barangay-approved identity-document retention policy (deletion at 30 days is provisional).
- Soft-delete vs. hard-delete policy.
- Canonical activity status enumeration (including how "ongoing" is represented).

## 6. Future / Out of Current Scope
- AI-assisted volunteer matching data model (future enhancement).
- Reporting/analytics tables (future).
