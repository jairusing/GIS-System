# TulongGIS — Progress Log

Chronological record of development progress. Newest entries at the top.

---

## 2026-12-14 - Stage 4 activity UI connected to the repository/service layer

- Connected the approved Activity Management UI to `ActivityService` and
  `ActivityRepository`. The listing, details, create, edit, and status-action pages now read
  and write live PostgreSQL records instead of demonstration activity data.
- Added `ActivityService::listActivities()` and repository list/read support with category,
  office, creator, latest status note, and first-session data. The service still owns
  validation, authorization, transactions, status transitions, history, and audit writes.
- Added a presentation mapper (`activity_view()`), session formatting helpers, and
  `includes/activity-ui.php` for form input/session normalization. Internal links use
  `activity_id`; the generated `ACT-YYYY-NNNN` reference remains the visible record number.
- Create and edit forms now POST to the server with CSRF protection, actor authorization,
  server-side service validation, and field-level error rendering. New activities start as
  drafts; status changes use the dedicated transition operation.
- Replaced the single start/end form fields with repeatable activity sessions. Existing
  sessions prefill the form; add/remove behavior is client-side only, with the service
  enforcing at least one valid chronological session.
- Details now render all sessions, live creator/account data, latest status note, and only the
  approved status actions from `ActivityService::allowedTransitions()`. Cancelled and completed
  records remain read-only and cannot be edited.
- Guests see published activities only. Staff see and manage all records; create, edit, and
  status actions require `manage_activities`, CSRF, and a signed-in actor.
- Removed the unused demonstration activity dataset. Poster uploads remain out of scope for
  Stage 4 and are shown as unavailable.
- Added `scripts/verify_stage4.php`; it passed 22 checks and rolled back all fixtures.
  PHP lint passed for 33 files and `node --check` passed for `activities.js`.
- Database state after verification: 0 activities, 0 sessions, 0 status-history rows,
  15 existing audit rows, and no Stage 4 fixtures.
- Status: **Stage 4 complete and verified. Awaiting review before Stage 5.**

---

## 2026-12-14 - Stage 3 activity repository and service layer implemented

- Added `includes/activity-repository.php` as the PDO data-access layer for categories,
  offices, activities, sessions, status history, and audit events. All queries use prepared
  statements; activity reads support row locking for updates and status changes.
- Added `includes/activity-service.php` to own activity validation, business rules,
  authorization checks, transactions, session synchronization, status transitions, and audit
  writes. Validation covers required fields, participation-specific capacities, chronological
  sessions, deadlines, lookup existence/active state, and allowed start statuses.
- Added `auth_user_can()` in `includes/auth.php`; `auth_can()` now delegates to it so services
  can evaluate permissions for an explicit staff actor without relying on the current session.
- Activity creation supports starting as draft or published. It lets PostgreSQL assign the
  `ACT-YYYY-NNNN` reference, stores sessions, writes the initial status-history row, and
  records `activity.created`.
- Editing locks the activity row, rejects cancelled/completed records, validates the full
  input, replaces sessions, and records `activity.updated` with changed fields and a
  session-change flag. Status changes use a dedicated transition operation with optional note;
  activity updates cannot change status directly.
- Status transitions enforce the approved matrix: draft to published/cancelled; published to
  postponed/cancelled/completed; postponed to published/cancelled/completed; terminal states
  have no outgoing transitions. Each transition writes history and `activity.status_changed`.
- Inactive categories/offices are rejected only when newly selected; existing legacy inactive
  references may remain unchanged.
- Create, update, and status operations run in transactions. When called inside an existing
  transaction, the service uses a savepoint so failures roll back only its own work.
- Added `scripts/verify_stage3.php`. It passed 71 checks covering lookups, authorization,
  creation, references, sessions, history, audit, editing, session replacement, validation,
  inactive lookups, transitions, terminal restrictions, rollback, and database privileges.
- No schema, trigger, or grant changes were made. The UI still uses demonstration data and
  preview-only actions; no poster upload or Stage 4 work was started.
- Database state after verification: 0 activities/sessions/history rows, 15 audit rows, and
  no temporary fixture rows.
- Status: **Stage 3 complete and verified. Awaiting review before Stage 4.**

---

## 2026-12-13 - Stage 2 authentication and authorization implemented

- Added `config/auth.php` and `includes/auth.php` for DB-backed staff sessions, login,
  logout, first-login/self-service password change, idle timeout, CSRF, flash messages,
  role checks, and route guards.
- Session hardening: `TULONGGIS_SESSID` cookie name, HttpOnly, SameSite=Lax, Secure when
  HTTPS, strict mode, and session-ID regeneration after login and password change.
- Added `public/login.php`, `public/logout.php`, and `public/password-change.php`;
  logout is POST-only and CSRF-protected. Added `public/assets/css/auth.css`.
- Added `scripts/create_initial_admin.php` for one-time CLI bootstrap. It refuses to run
  when staff already exist and creates an Administrator with `must_change_password = TRUE`.
- Protected the dashboard, create, and edit routes. Guests may open the activity listing
  and details, but only `published` records are rendered; draft/management actions,
  edit links, status controls, and internal record panels are hidden.
- Updated the shared masthead, sidebar, topbar, and footer for authenticated/guest states,
  staff card, change-password/sign-out actions, and flash messages.
- Role behavior: Administrator inherits Coordinator permissions; staff-management and
  audit permissions are Administrator-only. No staff-account administration screen yet.
- Created the local initial administrator `admin` through the CLI. The verification flow
  covered login, forced password change, logout, re-login, role checks, and timeout. The
  account was reset to a temporary password with mandatory first-login change for handoff.
- No Stage 3 persistence, poster upload, registration/resident data, or staff CRUD screens.
- Status: **Stage 2 complete and verified. Awaiting review before Stage 3.**

---

## 2026-12-12 - Stage 1 database foundation implemented

- Created PostgreSQL database `tulonggis` and roles `tulonggis_owner` (no login) and
  `tulonggis_app` (least-privilege login).
- Added numbered migrations under `database/` for tables, indexes/constraints, functions/
  triggers, provisional reference data, and grants.
- Implemented tables: `staff_users`, `activity_categories`, `organizing_offices`,
  `activity_reference_counters`, `activities`, `activity_sessions`,
  `activity_status_history`, `audit_logs`, and `activity_posters`.
- Implemented yearly `ACT-YYYY-NNNN` references, exactly-one initial status history,
  session-required checks, terminal-state guards, reference immutability, inactive-lookup
  validation, append-only history/audit, audit actor `RESTRICT`, and updated-at triggers.
- Seeded four provisional categories and six provisional organizing offices.
- Added `config/database.php` outside `public/` (ignored by git), a safe example config,
  and `includes/db.php` with PDO exceptions and `Asia/Manila` timezone.
- Added Apache deny rules (`.htaccess`) for `config/`, `includes/`, `database/`,
  `scripts/`, `docs/`, and `backups/`; direct HTTP requests now return 403 while the
  public application pages remain 200.
- Added `database/verify_stage1.sql`, `scripts/verify_stage1.php`, and `database/README.md`.
- Verification passed: SQL transaction suite rolled back all test data; PHP verification
  passed 34 checks covering schema, seeds, triggers, function security, timezone, and
  least-privilege grants.
- Added mandatory DBA capstone requirements to the DBA requirements and implementation
  plan: 1M+ generated records, `EXPLAIN ANALYZE` optimization, stored functions/procedures,
  roles/grants, triggers, physical streaming replication, and monitoring/failover/recovery.
- No authentication, registration, resident, identity, attendance, documentation, or
  activity persistence work was started. Activity pages remain demonstration-only.
- Status: **Stage 1 complete and verified. Awaiting review before Stage 2.**

---

## 2026-12-12 - Shared shell rebrand: paper masthead and light index rail
- Removed the invented `TG` square and `TG` favicon. The wordmark is now typographic only:
  `TulongGIS` with `Barangay Balele` beneath it. No replacement logo or favicon was invented;
  a custom icon remains pending an approved asset.
- Added `includes/masthead.php`, a full-width 60px paper masthead above the app shell. It holds
  the wordmark, barangay line, current date, and demonstration-data badge. At <=991px it becomes
  a compact 52px hamburger + wordmark row; the date/demo meta moves into the page header.
- Rebuilt the sidebar as a 248px light paper index rail with a right hairline and no branding.
  Navigation is now text-first, with 44px rows, muted secondary icons, and a 2px blue left-rule
  active state (no filled slab). Groups are `Community work` and `Administration`.
- Removed the repeated `Soon` pills; placeholders are muted and disabled, followed by one quiet
  `More sections are planned.` note. The staff card remains at the bottom.
- Changed the default dashboard page header to `Overview` with the welcome subtitle. Renamed
  the dashboard's first section to `Activity overview` to avoid a duplicate heading.
- Preserved the dashboard content/data/chart, all activity pages and interactions, navigation
  order, active-page logic, preview-only behavior, and mobile drawer backdrop/Escape/resize/
  `aria-expanded` behavior.
- Updated shell files: `includes/head.php`, `includes/masthead.php` (new),
  `includes/sidebar.php`, `includes/topbar.php`, `includes/sections/overview-stats.php`, and
  `public/assets/css/dashboard.css`.
- Verification:
  - PHP lint passed for all 19 application PHP files; both JS files passed `node --check`.
  - Dashboard and all activity pages returned HTTP 200.
  - Chrome 159 via CDP at 1440, 1280, 1024, 992, 768, 390, 375, 360, and 320 widths:
    0 console errors, 0 failed requests, no horizontal overflow.
  - Masthead sticky, sidebar sticky/fixed correctly, 0 `TG` marks, 0 favicon links, 7 placeholder
    items, 0 `Soon` labels, 44px nav rows, and a transparent active state with a 2px blue rule.
  - Mobile drawer opens/closes with backdrop and Escape; `aria-expanded` and body lock verified.
  - Activity listing filters/empty/reset, create validation/review, edit prefill, details action
    dialog, and dashboard chart still pass.
  - Impeccable shell selectors report 0 findings. Activity pages retain only their intentional
    approved cream/eyebrow (and existing preview) findings; the dashboard retains its pre-existing
    baseline findings.
- Screenshots added: `dashboard-desktop-v3.png`, `dashboard-mobile-v3.png`,
  `dashboard-mobile-sidebar-v3.png`. Activity screenshots and dialog captures were refreshed
  with the new shell.
- Status: **Shared shell redesign implemented. Awaiting review.**

---

## 2026-12-12 - Activity Management legibility and detector audit
- Raised activity-page functional labels and metadata to an 11px floor and helper/body copy
  to 12px in `public/assets/css/activities.css`. The rules load only on activity pages, so the
  approved dashboard baseline remains untouched.
- Improved search-placeholder and draft-status contrast, reduced the details prose measure,
  and applied `text-wrap: pretty` to note/help copy to remove orphan words.
- Re-ran Impeccable 0.1.42 at desktop and mobile widths. Activity pages now report only two
  intentional approved-design findings: the cream page background and the eyebrow above the
  page heading. No undersized-text, tiny-text, contrast, line-length, or straggler findings
  remain on those pages.
- Recorded the dashboard's pre-existing detector findings as an approved-baseline limitation
  rather than changing the approved dashboard.
- Re-verified 18/18 PHP lint, JS syntax, HTTP 200, desktop/mobile CDP rendering, listing
  filters and empty state, create validation and review, edit prefill, details actions, and
  dashboard chart. Refreshed all activity screenshots, including dialog captures.
- Status: **Activity Management UI preview complete. Awaiting review before the next screen.**

---

## 2026-12-11 — Activity Management UI implemented (Phase 2 preview)
- Implemented the Activity Management UI using the approved Civic Ledger system:
  - **Listing:** nine fictional activities, summary band, search, status/category filters,
    result count, reset behavior, capacity meters, and an empty state.
  - **Details:** status, schedule, location, participation settings, separate capacities,
    identity requirement, organizer/account distinction, poster placeholder, record metadata,
    and contextual status actions.
  - **Create/Edit:** shared form with required-field checks, schedule fields, participation
    type, conditional attendee/volunteer capacities, identity toggle, creator-account readout,
    optional manual creator name, poster preview, and a live activity summary.
  - **Status actions:** Publish, Postpone, Cancel, and Complete open preview-only confirmation
    dialogs. Postpone/Cancel include an optional note field. Confirmation shows an inline notice
    stating that nothing was saved.
- Added `includes/helpers.php`, `includes/data/activities-data.php`,
  `includes/activity-form.php`, and four public activity pages.
- Added `public/assets/css/activities.css` and `public/assets/js/activities.js`.
- Shared shell updates: Activities is now a functional sidebar link; topbar defaults and
  optional page styles/scripts preserve the dashboard output. The other seven navigation
  items remain placeholders.
- No backend, database, authentication, persistence, file upload, or real status transitions.
- Demonstration status/category/office/action behavior remains explicitly labeled; canonical
  status transitions and official lists remain pending clarification.
- Verification:
  - PHP lint passed for all 18 application PHP files; JS syntax checks passed.
  - All activity pages and the dashboard returned HTTP 200.
  - Chrome 159 via CDP at 1440x900 and 390x844: 0 console errors, 0 failed requests,
    no horizontal overflow, fonts loaded.
  - Listing filters, empty state, and reset verified; create-form validation and valid preview
    flow verified; details action confirmation verified; edit form prefill verified.
  - Dashboard still renders its five sections and Chart.js attendance chart.
- Screenshots saved: `activities-desktop.png`, `activities-mobile.png`,
  `activity-details-desktop.png`, `activity-details-mobile.png`,
  `activity-create-desktop.png`, `activity-create-mobile.png`,
  `activity-action-dialog.png`, `activity-action-dialog-mobile.png`,
  `activity-form-preview-dialog.png`.
- Status: **Activity Management UI preview complete. Awaiting review before the next screen.**

---

## 2026-12-11 — Coordinator Dashboard UI phase complete (approved baseline)
- Civic Ledger dashboard design approved as the visual baseline for TulongGIS.
- Preserved the approved baseline at `backups/dashboard-v2-approved/` (public, includes, and
  v2 screenshots). The pre-redesign version remains at `backups/dashboard-v1/`.
- Applied a mobile-only readability pass; desktop layout and sizing were left unchanged:
  - Increased small mobile label, meta, and timeline text sizes.
  - Increased the mobile attendance chart to 260px; raised x/y tick labels to 10px with
    additional tick padding.
- Confirmed out-of-scope navigation items remain non-functional placeholders:
  eight `span` items with `aria-disabled="true"` and no `href`; Dashboard remains the only link.
- No functionality, data, sections, or additional screens added.
- Verification:
  - PHP lint 11/11; JS syntax OK; page HTTP 200.
  - Console/network issues: 0.
  - No horizontal overflow at 1440x900 or 390x844.
  - All six attendance chart bars rendered; fonts loaded.
- Screenshots refreshed: `dashboard-desktop-v2.png`, `dashboard-mobile-v2.png`,
  `dashboard-mobile-sidebar-v2.png`.
- Status: **Coordinator Dashboard UI phase complete. Awaiting the next instruction before
  building another screen.**

---

## 2026-12-11 — Coordinator Dashboard visual redesign (Civic Ledger)
- Redesigned the dashboard's visual system without changing data, sections, navigation, or behavior.
- Preserved the pre-redesign implementation at `backups/dashboard-v1/` (public, includes, screenshots).
- Replaced bordered, shadowed panel cards with an editorial ledger: open sections, hairline rules,
  an asymmetric 7/5 grid, and deliberate vertical rhythm.
- Overview: lead total, proportional activity composition bar (upcoming/ongoing/completed),
  inline legend, and three supporting figures.
- Sidebar: narrower brand-led rail; active Dashboard uses a tinted state (no filled slab or
  one-sided accent bar); placeholder "Soon" markers recede.
- Upcoming: date-led schedule rows, hairline separators, thin capacity meters.
- Pending: ledger rows with initials, mono references/timestamps, status dot, restrained actions.
- Attendance: single quiet surface, larger rate, refined Chart.js bars and labels.
- Recent activity: connected timeline with smaller icon nodes and no boxed markers.
- Typography: Host Grotesk for headings, body, and key figures; IBM Plex Mono only for labels,
  references, timestamps, and measurements.
- Motion: one authored moment (staggered composition reveal); chart animation respects
  `prefers-reduced-motion`.
- Responsive: stacked ledger at <=1099px; off-canvas sidebar at <=991px; compact mobile
  stats, composition, and rows at <=600px.
- Verification:
  - PHP lint passed for all 11 PHP files.
  - Page, CSS, and JS each returned HTTP 200.
  - Console/network issues: 0 at 1440x900 and 390x844.
  - No horizontal overflow (scrollWidth equals viewport at both widths).
  - Fonts loaded; Chart.js rendered all six bars at both widths.
  - Screenshots: `dashboard-desktop-v2.png`, `dashboard-mobile-v2.png`,
    `dashboard-mobile-sidebar-v2.png` (v1 screenshots retained).
- Status: **Awaiting design review of the redesign.**

---

## 2026-12-11 — Coordinator Dashboard UI, first visual implementation
- Implemented the first visual version of the Coordinator Dashboard using the approved scaffold.
- Sections built: sidebar navigation, top header (welcome + current date), overview statistics,
  upcoming activities, pending registrations, attendance summary (Chart.js), recent system activity.
- Overview statistics use the confirmed set: total activities; upcoming/ongoing/completed
  activities; pending registrations; total registered participants; attendance summaries.
- Demo data stored in `includes/data/sample-data.php` and clearly labeled as fictional.
- Navigation items other than Dashboard remain inert visual placeholders.
- Registration approval/rejection controls are shown but disabled (no CRUD implemented).
- Attendance chart uses demonstration grouping; grouping/reporting period remains pending.
- No backend, database, authentication, or additional screens implemented.
- Verification:
  - PHP lint passed for all 11 PHP files.
  - Served via XAMPP Apache: page, CSS, and JS each returned HTTP 200; no PHP error strings.
  - Browser console: 0 errors, 0 failed requests (Chrome headless via Puppeteer).
  - No horizontal overflow at 1440px desktop or 390px mobile emulation.
  - Host Grotesk (600/700) and IBM Plex Mono loaded; Chart.js canvas rendered.
- Screenshots saved to `docs/DEVELOPMENT/screenshots/`.
- Status: **Awaiting coordinator design review.**

---

## 2026-12-11 — Documentation accuracy audit
- Audited all 22 documentation files against the approved requirements and decisions.
- Reclassified decided items that had been incorrectly marked "Pending clarification":
  - Dashboard overview statistics (total; upcoming/ongoing/completed; pending registrations;
    total registered participants; attendance summaries).
  - No waitlist in the initial prototype.
  - Registration auto-closes at deadline or capacity.
  - Minimal resident records (no email initially; age only when necessary).
  - Related confirmations (separate capacities, Present/Absent attendance, Chart.js,
    private view-only identity documents, photo visibility choice, reference numbers,
    shared activity management, individual staff accounts, AI matching as future).
- Recorded identity-document deletion (30 days) as a **provisional recommendation**, not confirmed.
- Resolved contradictions across `SYSTEM_REQUIREMENTS`, `SYSTEM_WORKFLOWS`,
  `DATABASE_DESIGN`, `DEVELOPMENT_PLAN`, SAD, DBA, and known-issues documents.
- Updated `DECISIONS_LOG` with D-14–D-27 and provisional P-01.
- No application features created; dashboard UI still not implemented.
- Status: **Awaiting design approval.**

---

## 2026-12-11 — Initial project setup (Phase 1)
- Inspected workspace: `C:\xampp\htdocs\TulongGIS` was empty.
- Confirmed approved project context, roles, decisions, and technology stack.
- Approved initial file structure, adjusted to use `public/` as web-accessible root.
- Created directory scaffold:
  - `public/`, `public/assets/css/`, `public/assets/js/`
  - `includes/`, `includes/data/`, `includes/sections/`
  - `docs/`, `docs/DEVELOPMENT/`, `docs/DBA/`, `docs/SAD/`
- Populated documentation set:
  - Top-level docs, DEVELOPMENT, DBA, and SAD documents.
- Created application scaffolding files as structural placeholders only
  (no dashboard UI implemented yet, per instruction).
- Status: **Awaiting dashboard UI design review/approval.**

### Decisions confirmed in this entry
- Chart library: Chart.js via CDN.
- Dashboard sections split into separate partials under `includes/sections/`.
- Sample data stored in `includes/data/sample-data.php`.
- Documentation maintained in `docs/`.
