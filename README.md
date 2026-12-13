# TulongGIS

Community Activity Management and Volunteer Coordination System for **Barangay Balele**.

> **Demonstration data notice:** All dashboard and activity data shown during the UI
> phase is fictional sample data for demonstration purposes only. It does not represent
> real residents, activities, or records.

## Current Status
Phase 2 UI — **Activity Management UI (preview-only)**; Stage 1 database foundation and
Stage 2 authentication complete.

- The Civic Ledger Coordinator Dashboard design is approved.
- Activity listing, create, edit, details, and status-action previews are implemented.
- Forms validate locally and show previews; nothing is saved, uploaded, or sent to a backend.
- PostgreSQL 18.6 database `tulonggis`, roles, Activity Management schema, triggers,
  and least-privilege grants are implemented and verified.
- Staff authentication, first-login password change, session timeout, CSRF protection,
  logout, role guards, and guest-only published activity access are implemented.
- Guests can browse published activities only. Dashboard, create, edit, and draft records
  require a signed-in staff account.
- Real activity persistence and staff-account administration screens are **not implemented
  yet**; activity pages still use demonstration data.

## Technology
- PHP 8.x (plain PHP, modular structure)
- HTML, CSS, JavaScript
- Bootstrap 5, Bootstrap Icons
- Chart.js (via CDN)
- PostgreSQL 18.6 + PDO (authentication uses staff records; activity pages remain demo data)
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
│  ├─ helpers.php        # Presentation helpers
│  ├─ db.php             # PDO connection helper
│  ├─ data/              # Fictional demonstration data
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
   `database/README.md`. Activity pages still use demonstration data.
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
