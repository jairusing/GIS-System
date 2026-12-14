# TulongGIS — Decisions Log

Approved decisions, newest at the top.

---

## 2026-12-14 - Stage 4 activity UI integration
| # | Decision | Status |
|---|---|---|
| D-63 | Connect the approved Activity Management UI directly to `ActivityService`/`ActivityRepository`; do not duplicate validation, transitions, or audit logic in pages | Confirmed |
| D-64 | New activities created from the UI start as drafts; status changes happen only through the approved transition actions | Confirmed |
| D-65 | Keep the generated `ACT-YYYY-NNNN` reference as the visible record number while internal links use `activity_id` | Confirmed |
| D-66 | Preserve the approved Civic Ledger layout and runtime behavior while replacing demonstration activity data with live records | Confirmed |
| D-67 | Defer poster uploads; show poster availability as unavailable in Stage 4 | Confirmed |

### Implementation notes
- Added `ActivityService::listActivities()` and repository list/read support for categories,
  offices, creators, latest status notes, and first-session data.
- Added `activity_view()` presentation mapping and `includes/activity-ui.php` form/session
  normalization. The service remains the only owner of activity business rules.
- Create/edit forms now require CSRF, a signed-in actor with `manage_activities`, and service
  validation. Details status actions call `changeStatus()`; terminal records stay read-only.
- Repeatable sessions are supported in the form; the service still enforces at least one valid
  chronological session.
- Removed `includes/data/activities-data.php`; the dashboard continues to use its separate
  demonstration sample data.
- `scripts/verify_stage4.php` passed 22 checks and rolled back all fixtures.

---


## 2026-12-14 - Stage 3 activity repository and service layer
| # | Decision | Status |
|---|---|---|
| D-56 | Implement Stage 3 as a PDO repository plus service layer only; do not reconnect the UI or start Stage 4 | Superseded by D-63 |
| D-57 | Keep validation, authorization, transactions, session synchronization, status transitions, and audit writes in the service; keep SQL in the repository | Confirmed |
| D-58 | Allow creation to start as draft or published; require dedicated status-transition operations for later changes | Confirmed |
| D-59 | Enforce the approved status matrix in the service as well as PostgreSQL; treat cancelled/completed as read-only | Confirmed |
| D-60 | Reject inactive categories/offices only when newly selected; allow unchanged legacy inactive references | Confirmed |
| D-61 | Record `activity.created`, `activity.updated`, and `activity.status_changed` audit events with actor and activity details | Confirmed |
| D-62 | Normalize date-only registration deadlines to 23:59:59 Asia/Manila | Provisional |

### Implementation notes
- Added `includes/activity-repository.php` and `includes/activity-service.php`; no schema,
  trigger, or grant changes were required.
- Added `auth_user_can()` so services can authorize an explicit actor; existing `auth_can()`
  delegates to it.
- Create, update, and status operations own their transaction or use a savepoint when an
  outer transaction is already active.
- The UI still uses demonstration data and preview-only actions. No poster upload,
  registration/resident data, identity documents, attendance, or staff CRUD was added.
- Verification passed 71 checks and committed no Stage 3 records.

---

## 2026-12-13 - Stage 2 authentication and authorization
| # | Decision | Status |
|---|---|---|
| D-48 | Implement staff authentication and authorization only; do not start activity persistence or staff-account administration screens | Confirmed |
| D-49 | Use database-backed staff sessions with a configurable 30-minute idle timeout | Confirmed |
| D-50 | Enforce CSRF on login, password-change, and logout forms; logout is POST-only | Confirmed |
| D-51 | Require first-login password change; staff may later change their own password after verifying the current one | Confirmed |
| D-52 | Use a provisional 12-character minimum password policy pending barangay confirmation | Provisional |
| D-53 | Administrator inherits all Coordinator permissions; staff/audit administration is Administrator-only | Confirmed |
| D-54 | Create the first Administrator through a one-time CLI bootstrap because `tulonggis_app` cannot insert staff | Confirmed |
| D-55 | Guests may view published activities only; dashboard/create/edit/draft records require staff login | Confirmed |

### Implementation notes
- Added `config/auth.php`, `includes/auth.php`, `public/login.php`, `public/logout.php`,
  `public/password-change.php`, `public/assets/css/auth.css`, and
  `scripts/create_initial_admin.php`.
- Session cookie uses HttpOnly, SameSite=Lax, Secure when HTTPS, and strict mode; session ID
  regenerates after login and password change.
- Login/logout/password-change attempts write audit events where applicable. Audit failures
  are logged but do not block authentication.
- The local initial administrator was created as `admin` with a temporary password; the
  account must change it at first sign-in.
- Activity content remains demonstration data; no Stage 3 persistence was started.

---

## 2026-12-12 - Stage 1 database foundation
| # | Decision | Status |
|---|---|---|
| D-39 | Proceed with Stage 1 database foundation only; do not start authentication | Confirmed |
| D-40 | Use database `tulonggis` with `tulonggis_owner` (no login) and `tulonggis_app` (least-privilege login) | Confirmed |
| D-41 | Generate yearly `ACT-YYYY-NNNN` references with an atomic counter; references are immutable | Confirmed |
| D-42 | Require exactly one `NULL → initial status` history row, verified by a deferred constraint trigger | Confirmed |
| D-43 | Make cancelled/completed activities read-only; protect status history and audit logs as append-only; use `RESTRICT` for the audit actor FK | Confirmed |
| D-44 | Limit application staff updates to approved columns; role/is_active remain owner/admin-only | Confirmed |
| D-45 | Reject inactive categories/offices on new selection while allowing existing legacy references | Confirmed |
| D-46 | Store local database credentials in `config/database.php` outside `public/`; keep an example config and ignore the real file | Confirmed |
| D-47 | Accept the seven DBA-PDF requirements as mandatory capstone requirements, completed in later DBA phases | Confirmed |

### Implementation notes
- Added `database/00`–`05` migrations, verification SQL/PHP, `includes/db.php`, and
  `database/README.md`.
- Added Apache `.htaccess` deny rules for `config/`, `includes/`, `database/`, `scripts/`,
  `docs/`, and `backups/`; direct HTTP access returns 403.
- Stage 1 tables cover staff, activity lookups, yearly reference counters, activities,
  sessions, status history, audit logs, and posters.
- Provisional category/office seeds and poster constraints remain subject to final
  barangay confirmation.
- Mandatory DBA phases still cover 1M+ generated records, `EXPLAIN ANALYZE` optimization,
  stored procedures, full roles/triggers demonstration, physical streaming replication,
  monitoring, failover/promotion, and recovery.
- No authentication, registration, resident tables, identity documents, attendance,
  documentation, or activity persistence was started.

---

## 2026-12-12 - Shared shell rebrand and navigation refinement
| # | Decision | Status |
|---|---|---|
| D-37 | Use a typographic TulongGIS wordmark in a full-width paper masthead with a light 248px index rail; do not invent a logo or monogram, and remove the `TG` square and favicon until an approved asset exists | Confirmed |
| D-38 | Navigation is text-first with a 2px blue left-rule active state and `Community work` / `Administration` groups; remove repeated `Soon` pills and use one planned-sections note | Confirmed |

### Implementation notes
- Added `includes/masthead.php` above the app shell; the sidebar no longer contains branding.
- Desktop masthead holds the wordmark, barangay line, date, and demo badge. At <=991px it becomes
  a compact hamburger + wordmark row, with date/demo moved into the page header.
- Sidebar rows have a 44px minimum height, muted secondary icons, transparent active background,
  and a blue left rule. The staff card remains at the bottom.
- The dashboard page header is `Overview`; its first section is now `Activity overview` to avoid
  repeating the heading.
- Approved dashboard content/data/chart, activity pages, navigation order, active-page logic,
  preview-only behavior, and mobile drawer behavior were preserved.
- A custom favicon or logo may be added only after the barangay approves an official asset.

---

## 2026-12-12 - Activity-page legibility and detector exceptions
| # | Decision | Status |
|---|---|---|
| D-36 | Activity-page functional text uses an 11px minimum and helper/body copy uses 12px; the approved cream background and eyebrow kicker are intentional detector exceptions | Confirmed |

### Implementation notes
- Updated only `public/assets/css/activities.css`, which is loaded by activity pages and not
  by the dashboard. The approved dashboard baseline was not modified.
- Cleared all undersized-text, tiny-text, contrast, line-length, and straggler findings from
  activity pages. Remaining detector findings are the intentional cream background and the
  eyebrow above the page heading.
- Dashboard detector findings remain pre-existing baseline issues; changing them would alter
  the approved visual baseline and is out of scope for this pass.

---

## 2026-12-11 — Activity Management UI (Phase 2 prototype)
| # | Decision | Status |
|---|---|---|
| D-30 | Phase 2 scope for this pass is Activity Management UI: listing, create, details, edit, and status-action surfaces | Confirmed |
| D-31 | Activities becomes a functional navigation link; the other seven out-of-scope navigation items remain placeholders | Confirmed |
| D-32 | The approved Civic Ledger dashboard remains the visual baseline; activity screens extend it with shared tokens and components | Confirmed |
| D-33 | Activity forms and status actions are preview-only; no activity, poster, or status change is persisted in this phase | Superseded by D-63 |
| D-34 | Demonstration status labels are Draft, Published, Postponed, Cancelled, and Completed; exact transitions remain pending clarification | Provisional |
| D-35 | Category, office, poster, search/filter, and schedule/timezone details shown in the UI are demonstration behavior pending clarification | Provisional |

### Implementation notes
- Added `includes/data/activities-data.php`, `includes/helpers.php`, and
  `includes/activity-form.php`.
- Added `public/activities.php`, `activity-create.php`, `activity-details.php`, and
  `activity-edit.php`, plus `assets/css/activities.css` and `assets/js/activities.js`.
- Search, filters, form validation, poster preview, live summary, and status confirmations
  operate locally in the browser.
- The dashboard content and visual system were preserved; only the shared shell gained
  default values and optional page asset support.
- Screenshots: `activities-desktop.png`, `activities-mobile.png`,
  `activity-details-desktop.png`, `activity-details-mobile.png`,
  `activity-create-desktop.png`, `activity-create-mobile.png`, plus dialog captures.

---

## 2026-12-11 — Coordinator Dashboard visual baseline approved
| # | Decision | Status |
|---|---|---|
| D-28 | Civic Ledger dashboard design approved as the visual baseline for TulongGIS | Confirmed |
| D-29 | Coordinator Dashboard UI phase complete; no further screens built until the next instruction | Confirmed |

### Implementation notes
- Approved baseline preserved at `backups/dashboard-v2-approved/`.
- Later edits are limited to mobile readability: larger small-text sizes and clearer
  attendance chart labels. No redesign, data changes, or new functionality.
- Out-of-scope navigation items remain non-functional placeholders.

---

## 2026-12-11 — Documentation accuracy audit (dashboard pre-implementation)
Confirmed during audit (several were previously mislabeled as pending):

| # | Decision | Status |
|---|---|---|
| D-14 | Dashboard overview statistics: total activities; upcoming, ongoing, and completed activities; pending registrations; total registered participants; attendance summaries | Confirmed |
| D-15 | No waitlist in the initial prototype | Confirmed |
| D-16 | Attendee and volunteer capacities are separate | Confirmed |
| D-17 | Registration auto-closes at the deadline or when capacity is reached | Confirmed |
| D-18 | Attendance recorded manually as Present or Absent | Confirmed |
| D-19 | Chart.js used for dashboard charts | Confirmed |
| D-20 | Identity documents are private, view-only for authorized staff, no download | Confirmed |
| D-21 | Resident records are minimal: full name, contact number, optional purok/address; age only when necessary; no email initially | Confirmed |
| D-22 | Resident participation and volunteer history are maintained | Confirmed |
| D-23 | Coordinators choose whether activity documentation photos are public or private | Confirmed |
| D-24 | Registration reference numbers are generated for residents | Confirmed |
| D-25 | Coordinators can manage all activities regardless of creator | Confirmed |
| D-26 | Staff accounts are individual; Administrators manage staff accounts | Confirmed |
| D-27 | AI-assisted volunteer matching is a future enhancement, not in the prototype | Confirmed |

### Provisional recommendation (NOT confirmed)
- P-01: Identity documents are deleted 30 days after the registration decision, subject to
  the barangay's approved retention policy.

### Audit note
- Corrected items previously marked "Pending clarification" that were in fact decided.
- Removed resolved items (dashboard statistics, no waitlist, deadline/capacity close) from
  pending lists across requirements, workflows, database, SAD, and known-issues documents.
- Preserved the distinction between confirmed decisions, provisional recommendations, and
  genuinely undecided matters.

---

## 2026-12-11 — Initial setup decisions
| # | Decision | Rationale |
|---|---|---|
| D-01 | Use plain PHP 8.x with a modular structure | Approved technology direction; beginner-friendly. |
| D-02 | Use Bootstrap 5 and Bootstrap Icons | Approved UI framework. |
| D-03 | Use Chart.js via CDN for the attendance chart | Approved chart option (Option A). |
| D-04 | Split dashboard sections into `includes/sections/*.php` | Cleaner organization; review sections independently. |
| D-05 | Store sample data in `includes/data/sample-data.php` | Keep demo data server-side, out of public assets. |
| D-06 | Use `public/` as the web-accessible application root | Standard docroot separation; protects `includes/`, `docs/`. |
| D-07 | Keep `includes/`, `docs/`, and `README.md` outside `public/` | Security and organization. |
| D-08 | Dashboard phase is UI-only (no backend/database) | Approved phase scope. |
| D-09 | Use fictional sample data clearly labeled as demonstration data | Approved. |
| D-10 | Do not use Laravel, React, or Node.js | Approved constraint. |
| D-11 | Maintain Markdown documentation in `docs/` throughout development | Approved documentation requirement. |
| D-12 | Keep future recommendations separate from prototype scope | Approved documentation guidance. |
| D-13 | Preserve DBA and SAD documents even though not yet implemented | Approved documentation requirement. |

## Design decisions
- Background: `#eceae5` (warm off-white).
- Brand accent: `#1d4ed8`.
- Dark buttons: `#1a1c20`.
- Headings: Host Grotesk.
- Supporting text: IBM Plex Mono.
- Sharp corners and square buttons.
- Professional administrative look (not a marketing site).

## Open decisions (Pending clarification)
- Canonical activity status labels and transition matrix.
- Activity search/filter matching semantics.
- Official activity categories and organizing-office options.
- Attendance chart data grouping/granularity (Chart.js is confirmed).
- Registration reference number format (generation is confirmed).
- Audit log events and visibility for Coordinators.
- Identity-document retention policy (30-day deletion is provisional).
- Remaining Coordinator screen scope after the Activity Management UI.
- Contact number and age validation rules.
