# TulongGIS — System Requirements

This document records approved requirements derived from project planning context.

**Status legend**
- **Confirmed** — approved decision; build accordingly.
- **Provisional recommendation** — proposed but not yet approved.
- **Pending clarification** — genuinely undecided; requires a decision.

## 1. Functional Requirements

### 1.1 Accounts and Access (Staff)
- FR-A1: The system shall provide individual staff accounts, even when staff share computers.
- FR-A2: The system shall support two staff roles: Administrator and Coordinator.
- FR-A3: The Administrator shall have all Coordinator permissions, plus staff account management and system settings.
- FR-A4: Coordinators shall manage activities, registrations, attendance, documentation, and reports.

### 1.2 Activities
- FR-B1: Activities shall include title, description, category, organizing office, schedule,
  location, participation type, capacities, registration deadline, and optional poster.
- FR-B2: Participation type shall support attendees, volunteers, or both.
- FR-B3: Attendee capacity and volunteer capacity shall be configured separately.
- FR-B4: Coordinators shall be able to publish, edit, postpone, cancel, and complete activities.
- FR-B5: Activities shall be shared across all Coordinators; any Coordinator can manage any activity.
- FR-B6: Registration shall close automatically when the registration deadline is reached or when
  capacity is reached, whichever comes first.
- FR-B7: There shall be no waitlist in the initial prototype.

**Stage 4 implementation note (2026-12-14):** The Activity Management UI is connected to
the Stage 3 service. Listing, create, edit, details, and Publish/Postpone/Cancel/Complete
actions persist to PostgreSQL. Search and filtering use live records; validation runs in the
browser and on the server. Guests see published activities only. Poster uploads remain
unavailable. The canonical status labels and transition matrix are enforced.

### 1.3 Resident Registration (Guest)
- FR-C1: Residents shall register through a short form without logging in.
- FR-C2: Required resident information: full name and contact number.
- FR-C3: Purok/address shall be optional.
- FR-C4: Age shall be collected only when necessary for an activity.
- FR-C5: No email address shall be collected in the initial prototype.
- FR-C6: Residents may upload proof of identity when an activity requires it.
- FR-C7: Each registration shall receive a unique registration reference number.
- FR-C8: Coordinators shall manually approve or reject registrations.
- FR-C9: Coordinators shall be able to manually encode walk-in registrations.

### 1.4 Attendance
- FR-D1: Attendance shall be recorded manually as Present or Absent.

### 1.5 Documentation
- FR-E1: Completed activities shall support an accomplishment summary and uploaded photos.
- FR-E2: Coordinators shall decide whether activity documentation photos are public or private.

### 1.6 Resident History
- FR-F1: Resident records shall maintain participation and volunteer history across activities.

### 1.7 Audit
- FR-G1: Audit logs shall record important staff actions.

### 1.8 Public Browsing
- FR-H1: Guests shall be able to browse published activities.

### 1.9 Dashboard (Phase 1 UI scope)
- FR-I1: The Coordinator Dashboard shall contain:
  - Sidebar navigation
  - Top header with welcome message and date
  - Overview statistics
  - Upcoming activities
  - Pending registrations
  - Attendance summary with a chart
  - Recent system activity
- FR-I2: Overview statistics shall include total activities; upcoming, ongoing, and completed
  activities; pending registrations; total registered participants; and attendance summaries.
- FR-I3: The attendance summary chart shall be implemented with Chart.js.
- FR-I4: Dashboard data shall be fictional sample data clearly treated as demonstration data.

## 2. Non-Functional Requirements

### 2.1 Privacy and Security
- NFR-S1: Identity documents shall be private and viewable only by authorized staff.
- NFR-S2: There shall be **no download feature** for identity documents.
- NFR-S3: Individual staff accounts are required even on shared computers.
- NFR-S4: Staff actions of importance shall be recorded in audit logs.
- NFR-S5 (Provisional recommendation): Identity documents should be deleted 30 days after the
  registration decision, subject to the barangay's approved retention policy. **Not yet confirmed.**

### 2.2 Usability and Design
- NFR-U1: The interface shall be clean, modern, and professional — an administrative application,
  not a marketing website.
- NFR-U2: The interface shall be responsive across desktop and mobile.
- NFR-U3: The interface shall use sharp corners and square buttons.

### 2.3 Technology
- NFR-T1: Use PHP 8.x.
- NFR-T2: Use PostgreSQL accessed through PDO (Stage 1 foundation implemented).
- NFR-T3: Use HTML, CSS, JavaScript, Bootstrap 5, Bootstrap Icons, and Chart.js.
- NFR-T4: Use Composer for PHP dependencies when needed.
- NFR-T5: Do not use Laravel, React, or Node.js.

### 2.4 Delivery
- NFR-D1: Work incrementally, screen by screen.
- NFR-D2: The prototype should be polished within approximately one week.
- NFR-D3: Establish and approve the dashboard visual design before building other screens.

## 3. Provisional Recommendations
The following is proposed but **not yet approved**:
- Identity documents deleted 30 days after the registration decision, subject to the barangay's
  approved retention policy.

## 4. Pending Clarification (genuinely undecided)
- Exact list of activity categories and organizing offices.
- Canonical activity status labels and the allowed transition matrix.
- Activity search/filter matching semantics.
- Attendance chart data grouping/granularity (Chart.js is confirmed; grouping is not).
- Activity schedule formatting and timezone handling.
- Registration reference number format (generation is confirmed; format is not).
- Proof-of-identity accepted file types and size limits.
- Notification mechanisms (if any) for registration status.
- Reports requirements for Coordinators.
- Audit log events and whether Coordinators may view audit logs.
- Identity document storage approach and the barangay's approved retention policy.
- Contact number and age validation rules.
