# TulongGIS — SAD Requirements

> System Analysis and Design documentation. Preserved even though implementation is
> in the initial UI phase.

## 1. Purpose
Define the analysis and design basis for TulongGIS so design decisions remain documented
as implementation proceeds screen by screen.

## 2. Actors
- Administrator (staff).
- Coordinator (staff).
- Guest (public visitor).
- Resident (account-less participant, interacts via registration form).

## 3. Functional Scope (analysis view)
- Staff account management (Administrator).
- Activity lifecycle management (create/publish/edit/postpone/cancel/complete).
- Account-less resident registration with optional proof of identity.
- Manual approval/rejection of registrations.
- Walk-in registration encoding.
- Manual attendance recording (Present/Absent).
- Activity documentation (accomplishment summary, photos, public/private).
- Resident participation and volunteer history.
- Audit logging of important staff actions.
- Dashboard statistics: total; upcoming/ongoing/completed activities; pending registrations;
  total registered participants; attendance summaries.

## 4. Non-Functional Scope
- Privacy of identity documents; no download.
- Individual staff accounts on shared computers.
- Responsive, professional administrative UI.
- Plain PHP, PostgreSQL, PDO, Bootstrap 5, Chart.js; no Laravel/React/Node.

## 5. Design Constraints
- Activities shared across all Coordinators.
- Separate attendee and volunteer capacities.
- Residents have no accounts.
- Required registration data: full name and contact number; purok optional; age only when needed.
- No email is collected in the initial prototype.
- Registration closes automatically at the deadline or when capacity is reached; no waitlist.

## 6. Deliverables (documentation)
- Use cases (`USE_CASES.md`).
- System diagrams (`SYSTEM_DIAGRAMS.md`).
- Process flows (`PROCESS_FLOWS.md`).

## 7. Provisional Recommendations
- Identity documents deleted 30 days after the registration decision, subject to the
  barangay's approved retention policy. **Not yet confirmed.**

## 8. Pending Clarification
- Detailed domain model and UML diagrams not yet produced.
- Screen inventory beyond the dashboard (Phase 2).
- Exact reporting requirements.
- Validation rules for contact number / age.
- Attendance chart data grouping/granularity.
