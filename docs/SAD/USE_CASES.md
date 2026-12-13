# TulongGIS — Use Cases

## Actors
- **Administrator** — all Coordinator permissions plus staff management and settings.
- **Coordinator** — manages activities, registrations, attendance, documentation, reports.
- **Guest** — browses published activities and registers without an account.
- **Resident** — participates via registration form (no account).

---

## UC-01 Browse Published Activities
- **Actor:** Guest
- **Description:** Guest views published activities.
- **Main flow:** Guest opens the activity list → system shows published activities.
- **Postcondition:** Guest can select an activity to register for.

## UC-02 Register for an Activity
- **Actor:** Guest
- **Description:** Guest registers without an account.
- **Main flow:** Guest opens registration form → provides full name and contact number →
  optionally purok/address → provides age only if activity requires → uploads proof of
  identity if required → submits.
- **Rule:** Registration is accepted only before the deadline and before capacity is reached;
  there is no waitlist. No email is collected.
- **Postcondition:** Registration created with a unique reference number.

## UC-03 Approve or Reject Registration
- **Actor:** Coordinator
- **Description:** Manually review a pending registration.
- **Main flow:** Coordinator reviews pending registration → approves or rejects.
- **Postcondition:** Registration status updated.

## UC-04 Encode Walk-in Registration
- **Actor:** Coordinator
- **Description:** Manually encode a walk-in registration.
- **Postcondition:** Walk-in registration created following approval and reference rules.

## UC-05 Manage Activity
- **Actor:** Coordinator
- **Description:** Create, publish, edit, postpone, cancel, or complete an activity.
- **Rule:** Any Coordinator can manage any activity, regardless of who created it.
- **Postcondition:** Activity state updated.

## UC-06 Record Attendance
- **Actor:** Coordinator
- **Description:** Record Present or Absent per participant.
- **Postcondition:** Attendance stored.

## UC-07 Add Activity Documentation
- **Actor:** Coordinator
- **Description:** For a completed activity, add accomplishment summary and photos;
  set photos public or private.
- **Postcondition:** Documentation stored.

## UC-08 Manage Staff Accounts
- **Actor:** Administrator
- **Description:** Create/manage individual staff accounts and settings.
- **Postcondition:** Staff accounts updated.

## UC-09 View Resident History
- **Actor:** Coordinator
- **Description:** View a resident's participation and volunteer history.
- **Postcondition:** History displayed to authorized staff.

## UC-10 View Audit Log
- **Actor:** Administrator
- **Description:** Review audit entries of important staff actions.
- **Status:** Visibility for Coordinators — **Pending clarification**.

---

## Pending Clarification
- Notification of registration decisions to Guests.
- Reports available to Coordinators.

## Resolved during documentation audit (2026-12-11)
- Waitlist behavior — confirmed: no waitlist; registration closes at capacity.
- Registration deadline enforcement — confirmed: registration closes at the deadline.

## Provisional Recommendation
- Identity documents deleted 30 days after the registration decision, subject to the
  barangay's approved retention policy.
