# TulongGIS — System Diagrams

> Diagram artifacts have **not** been produced yet. This document reserves space and
> records intended diagrams. All specifics are **Pending clarification**.

## 1. Intended Diagrams
- Context diagram (external actors: Guest, Resident, Coordinator, Administrator).
- Use case diagram (actors and use cases).
- Entity relationship diagram (activities, residents, registrations, attendance,
  documentation, identity documents, staff accounts, audit logs).
- Activity lifecycle state diagram (draft → published → postponed/cancelled → completed).
- Registration lifecycle state diagram (pending → approved/rejected).
- Deployment diagram (XAMPP/Apache/PHP, PostgreSQL, public docroot).

## 2. Known Elements to Represent
- Actors: Administrator, Coordinator, Guest, Resident.
- Key entities: Activity, Resident, Registration, Attendance, Documentation, Identity Document,
  Staff Account, Audit Log.
- Deployment: `public/` as docroot; `includes/` outside docroot; PostgreSQL via PDO.

## 3. Status
- No diagrams committed.
- Diagram tooling/format: **Pending clarification** (e.g., Mermaid, image exports).
