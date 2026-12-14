# TulongGIS

Community Activity Management and Volunteer Coordination System for **Barangay Balele**.

> **Demonstration data notice:** Dashboard sections still use fictional sample data for
> demonstration purposes only. Activity pages use live PostgreSQL records and do not represent
> seeded residents or demonstration activities.

## Current Status
Phase 2 UI - **Activity Management (live)**; Stage 1 database foundation, Stage 2
authentication, Stage 3 activity repository/service, and Stage 4 UI integration complete.

- The Civic Ledger Coordinator Dashboard design is approved.
- Activity listing, create, edit, details, and status actions are implemented and persist to
  PostgreSQL through the Stage 3 service.
- Forms require CSRF, sign-in, and server-side validation; guests see published activities only.
- PostgreSQL 18.6 database `tulonggis`, roles, Activity Management schema, triggers,
  and least-privilege grants are implemented and verified.
- Staff authentication, first-login password change, session timeout, CSRF protection,
  logout, role guards, and guest-only published activity access are implemented.
- Activity creation, editing, session synchronization, status transitions, history, and audit
  records are implemented in a PDO repository/service layer and verified.
- The repository/service is wired to the activity UI. Poster uploads, registration/resident
  data, and staff-account administration screens are **not implemented yet**.

## Technology
- PHP 8.x (plain PHP, modular structure)
- HTML, CSS, JavaScript
- Bootstrap 5, Bootstrap Icons
- Chart.js (via CDN)
- PostgreSQL 18.6 + PDO (authentication and activity records)
- Composer for PHP dependencies when needed

Not used: Laravel, React, Node.js.

## Project Structure
```
TulongGIS/
├─ public/               # Web-accessible application root (docroot)
│  ├─ index.php          # Protected dashboard entry point
│  ├─ login.php          # Staff sign in
│  ├─ logout.php         # POST-only sign out
│  ├─ password-change.php
│  ├─ activities.php     # Public/staff activity listing
│  ├─ activity-create.php
│  ├─ activity-details.php
│  ├─ activity-edit.php
│  └─ assets/            # css/, js/
├─ includes/             # Server-side partials (NOT web-accessible)
│  ├─ auth.php           # Sessions, CSRF, login, roles, guards
│  ├─ activity-form.php  # Shared create/edit form
│  ├─ activity-repository.php # PDO activity data access
│  ├─ activity-service.php    # Activity validation/workflows
│  ├─ helpers.php        # Presentation helpers
│  ├─ db.php             # PDO connection helper
│  ├─ data/              # Fictional dashboard sample data
│  └─ sections/          # Dashboard section partials
├─ config/               # Local database/auth config (NOT web-accessible)
├─ database/             # Stage 1 migrations, seeds, verification
├─ scripts/              # CLI verification, bootstrap, and cleanup tools
├─ docs/                 # Project documentation
└─ README.md
```

## Running Locally (XAMPP)
1. Place the project at `C:\xampp\htdocs\TulongGIS`.
2. Start Apache in the XAMPP Control Panel.
3. Serve `public/` as the application root. Either:
   - Open `http://localhost/TulongGIS/public/`, or
   - Configure a VirtualHost whose DocumentRoot points to `.../TulongGIS/public`.
4. Only the contents of `public/` are web-accessible.
5. For the database foundation, copy `config/database.example.php` to
   `config/database.php` and set the local `tulonggis_app` password, then follow
   `database/README.md`. Activity pages then use the configured PostgreSQL database.
6. Create the first administrator from the command line (once, on an empty staff table):
   `php scripts\create_initial_admin.php --username=admin --full-name="Barangay Administrator"`.
   Provide the bootstrap PostgreSQL credentials through
   `TULONGGIS_DB_ADMIN_USER`/`TULONGGIS_DB_ADMIN_PASSWORD` and the temporary password
   through `TULONGGIS_INITIAL_ADMIN_PASSWORD` or `--password-stdin`.
7. Sign in at `http://localhost/TulongGIS/public/login.php`. The first login requires a
   password change. Guests may browse `activities.php`; staff-only pages redirect to sign in.
8. Sensitive directories (`.htaccess` deny rules) return 403 when requested directly;
   keep those rules enabled and serve only `public/` in production.

## Documentation
See `docs/` for project overview, requirements, roles, workflows, architecture,
technology stack, database design (Stage 1 implemented + conceptual), development logs,
and DBA/SAD documents. Database setup and verification commands are in
`database/README.md`.

## Development Approach
Work incrementally, screen by screen. Establish and approve the dashboard visual design
before implementing remaining screens and the backend.
