# TulongGIS — System Workflows

This document describes approved workflows. Details not yet decided are marked
**Pending clarification**; provisional recommendations are marked as such.

## 1. Activity Lifecycle
1. Coordinator creates an activity with title, description, category, organizing office,
   schedule, location, participation type, capacities, registration deadline, optional poster.
2. Coordinator publishes the activity, making it visible to Guests.
3. Coordinator may edit, postpone, cancel, or complete the activity.
4. Registration closes automatically at the registration deadline or when capacity is
   reached, whichever comes first. There is no waitlist.
5. A completed activity may receive an accomplishment summary and photos.

**Phase 2 UI note (2026-12-11):** The Activity Management prototype demonstrates listing,
create, edit, details, and the Publish/Postpone/Cancel/Complete actions. These actions are
preview-only: they open a confirmation dialog and explicitly state that nothing is saved.
The canonical status labels and exact transition rules remain pending clarification.

## 2. Resident Registration (Guest, no account)
1. Guest browses published activities.
2. Guest opens the short registration form.
3. Guest provides required full name and contact number.
4. Purok/address is optional.
5. Age is collected only when necessary for the activity.
6. No email address is collected in the initial prototype.
7. If the activity requires it, Guest uploads proof of identity.
8. Guest submits the registration.
9. The registration is accepted only while the activity is open (before the deadline and
   before capacity is reached). There is no waitlist.
10. System issues a unique registration reference number.

## 3. Registration Approval
1. Coordinator reviews pending registrations.
2. Coordinator approves or rejects a registration.
3. Approved/rejected status is associated with the registration.
   (Notification mechanism is Pending clarification.)

## 4. Walk-in Registration
1. Coordinator manually encodes a walk-in registration on behalf of a resident.
2. Walk-in registration follows the same review/approval and reference-number rules.

## 5. Attendance
1. Coordinator records attendance manually as Present or Absent.
2. Attendance contributes to the activity's attendance summary.

## 6. Activity Documentation
1. For a completed activity, Coordinator adds an accomplishment summary.
2. Coordinator uploads photos.
3. Coordinator decides whether photos are public or private.
4. Identity documents remain private and are never downloadable.

## 7. Resident History
1. Resident records accumulate participation and volunteer history across activities.

## 8. Audit Logging
1. Important staff actions are written to an audit log.
2. Exact events logged and who may view them are **Pending clarification**.

## 9. Dashboard (Phase 1 UI)
1. The dashboard presents fictional demonstration data.
2. It shows overview statistics, upcoming activities, pending registrations,
   attendance summary chart (Chart.js), and recent system activity.
3. No backend actions are performed in this phase.

## 10. Open Workflow Questions (genuinely undecided)
- Canonical activity status labels and the allowed Publish/Postpone/Cancel/Complete
  transition matrix — **Pending clarification**.
- How Guest learns of approval/rejection — **Pending clarification**.
- The barangay's approved identity-document retention policy — **Pending clarification**.
  (Provisional recommendation: delete identity documents 30 days after the registration
  decision, subject to that policy.)

## 11. Resolved during documentation audit (2026-12-11)
- Registration deadline enforcement — decided: registration closes automatically at the deadline.
- Capacity-overflow handling — decided: registration closes automatically at capacity; no waitlist.
