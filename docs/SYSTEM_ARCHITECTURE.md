# TulongGIS — System Architecture

## 1. Overview
TulongGIS is a plain-PHP web application organized in a modular, beginner-friendly structure.
It uses server-rendered PHP partials for layout and a PostgreSQL 18.6 database foundation.
Stage 2 authentication is wired to public/staff routes; activity content is still
demonstration data. No Laravel, React, or Node.js is used.

## 2. Directory Structure

```
TulongGIS/
├─ public/                 # Web-accessible application root (docroot)
│  ├─ index.php            # Protected dashboard entry point
│  ├─ login.php            # Staff sign in
│  ├─ logout.php           # POST-only sign out
│  ├─ password-change.php  # First-login/self-service password change
│  ├─ activities.php       # Public/staff listing (published-only for guests)
│  ├─ activity-create.php  # Protected create form
│  ├─ activity-details.php # Public/staff record (published-only for guests)
│  ├─ activity-edit.php    # Protected edit form
│  └─ assets/
│     ├─ css/              # dashboard.css, activities.css, auth.css
│     └─ js/               # dashboard.js, activities.js
├─ includes/               # Server-side includes (NOT web-accessible)
│  ├─ auth.php             # Sessions, CSRF, login, roles, route guards
│  ├─ head.php
│  ├─ masthead.php          # Full-width wordmark/date/demo header
│  ├─ sidebar.php
│  ├─ topbar.php
│  ├─ footer.php
│  ├─ helpers.php          # Presentation helpers
│  ├─ activity-form.php    # Shared create/edit form
│  ├─ db.php               # PDO connection helper
│  ├─ data/                # Sample/demo data
│  └─ sections/            # Dashboard section partials
├─ config/                 # Local secrets (NOT web-accessible)
│  ├─ auth.php             # Session/password policy
│  ├─ database.php         # Ignored local credentials
│  └─ database.example.php
├─ database/               # Stage 1 migrations and verification
├─ scripts/                # CLI verification/bootstrap/cleanup tools
├─ docs/                   # Project documentation
└─ README.md
```

## 3. Request Flow (current phase)
1. The web server serves `public/` as the application root.
2. `includes/auth.php` starts the secure session, enforces timeout/CSRF, loads the
   current staff account from PostgreSQL, and applies route guards.
3. `head.php` opens the document and renders `masthead.php`; the page then adds
   `sidebar.php` → `topbar.php` → page content → `footer.php`.
4. Guests may open `activities.php` and published `activity-details.php` records.
   `index.php`, create, edit, and password-change require a signed-in staff account.
5. Dashboard sections read fictional data from `includes/data/sample-data.php`.
6. Activity pages use `includes/helpers.php` and fictional records from
   `includes/data/activities-data.php`; create/edit share `includes/activity-form.php`.
7. Client-side filtering, validation, live previews, and status confirmations run in
   `assets/js/activities.js`. No activity is persisted in this stage.

## 4. Layering
- **Presentation:** HTML/CSS/JS in `public/`, Bootstrap 5, Bootstrap Icons, Chart.js.
- **View composition:** PHP partials in `includes/`, `includes/sections/`, and the shared
  activity form.
- **Authentication:** `includes/auth.php` + `config/auth.php` provide DB-backed staff
  sessions, CSRF, timeout, password changes, role checks, and guest/staff guards.
- **Data:** Staff authentication uses PostgreSQL; activity content remains demonstration
  data in `includes/data/` until Stage 3.
- **Data access foundation:** PDO helper in `includes/db.php` against PostgreSQL 18.6;
  least-privilege application role `tulonggis_app`.

## 5. Security Architecture (implemented in part)
- Only `public/` is web-accessible; `includes/`, `config/`, `database/`, `scripts/`, and
  `docs/` stay outside it.
- PostgreSQL roles: `tulonggis_owner` (no login) and `tulonggis_app` (least privilege).
- Activity/status/audit integrity is enforced with constraints and triggers.
- Identity documents are private and viewable only by authorized staff, with no download
  feature; identity-document storage is not implemented yet.
- Individual staff accounts are required, even on shared computers. Stage 2 implements
  DB-backed login, first-login password change, logout, a configurable 30-minute idle
  timeout, CSRF-protected forms, and Administrator/Coordinator role checks.
- The session uses an HttpOnly, SameSite=Lax cookie and regenerates its ID after login and
  password change.
- Important staff actions are written to append-only audit logs, including login, logout,
  password change, and initial-admin bootstrap.
- Guests see published activities only; staff management routes require authentication.

## 6. Design System
- Warm off-white background: `#eceae5`
- Brand accent: `#1d4ed8`
- Dark buttons: `#1a1c20`
- Headings: Host Grotesk
- Supporting text: IBM Plex Mono
- Sharp corners and square buttons.

## 7. Current State
Coordinator Dashboard and preview-only Activity Management UI are implemented.
The Stage 1 PostgreSQL database foundation, roles, migrations, PDO helper, and verification
are implemented. Stage 2 staff authentication and route protection are implemented.
Activity persistence, registration, identity documents, attendance, documentation, staff
administration screens, and later DBA phases are **not implemented**.
