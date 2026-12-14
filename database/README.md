# TulongGIS Database (Stage 1)

PostgreSQL 18 database foundation for Activity Management. Stage 1 creates the
database, roles, tables, indexes, functions, triggers, seed reference data, and
least-privilege grants. Stage 2 adds application authentication on top of
`staff_users`. Stage 3 adds the PHP repository/service layer for activity persistence, and
Stage 4 connects the activity UI to it. Their verification uses this schema and commits no
test data. Registration workflows remain unimplemented.

## Roles

| Role | Purpose | Login |
|---|---|---|
| `tulonggis_owner` | Owns schema objects and `SECURITY DEFINER` functions | No |
| `tulonggis_app` | Application connection with least privilege | Yes |

`tulonggis_app` can read activities/staff/lookups, create and update activities,
manage sessions and posters, append status history and audit logs, and update only
approved staff columns. It cannot delete activities, edit history/audit rows, write
the reference counter, or create schema objects.

## Migration Order

Run from `C:\xampp\htdocs\TulongGIS` as a PostgreSQL superuser. Replace
`<app-password>` with the password stored in `config/database.php`.

```powershell
$env:PGPASSWORD='<postgres-password>'
$psql = 'C:\Program Files\PostgreSQL\18\bin\psql.exe'

& $psql -U postgres -d postgres -v app_password="<app-password>" -f database\00_create_database_and_role.sql
& $psql -U postgres -d tulonggis -v ON_ERROR_STOP=1 -f database\01_tables.sql
& $psql -U postgres -d tulonggis -v ON_ERROR_STOP=1 -f database\02_constraints_and_indexes.sql
& $psql -U postgres -d tulonggis -v ON_ERROR_STOP=1 -f database\03_functions_and_triggers.sql
& $psql -U postgres -d tulonggis -v ON_ERROR_STOP=1 -f database\04_seed_reference_data.sql
& $psql -U postgres -d tulonggis -v ON_ERROR_STOP=1 -f database\05_privileges.sql
```

The scripts are ordered and assume a fresh database. Do not rerun `01_tables.sql`
against an existing schema without a migration plan.

## Verification

SQL verification runs inside a transaction and rolls all test data back:

```powershell
& $psql -U postgres -d tulonggis -v ON_ERROR_STOP=1 -f database\verify_stage1.sql
```

PHP verification connects as `tulonggis_app` and checks schema, seeds, triggers,
function security, timezone, and grants:

```powershell
php scripts\verify_stage1.php
```

Both commands must pass before Stage 1 is considered complete.

Stage 3 verification connects as `tulonggis_app`, exercises the activity
repository/service layer inside a transaction, and rolls all test data back. Inactive
lookup fixtures use a separate admin connection:

```powershell
$env:TULONGGIS_DB_ADMIN_USER='postgres'
$env:TULONGGIS_DB_ADMIN_PASSWORD='<postgres-password>'
php scripts\verify_stage3.php
```

The Stage 3 run must report all checks as passed and leave 0 activities, 0 sessions,
0 status-history rows, and no temporary lookup fixtures.

Stage 4 verification exercises the connected activity UI pages and service actions inside a
transaction and rolls all fixtures back:

```powershell
php scripts\verify_stage4.php
```

The Stage 4 run must report 22 of 22 checks passed and leave no activities, sessions, or
status-history fixtures.

## Configuration

`config/database.php` is outside `public/` and contains the local application
credentials. It must not be served by the web server or committed to version
control. The application connects through `includes/db.php`, which enforces PDO
exceptions and the `Asia/Manila` session timezone. Apache deny rules in `config/`
and the other sensitive directories return 403 for direct requests.

## Initial Administrator

The `tulonggis_app` role intentionally has no `INSERT` privilege on `staff_users`.
Create the first administrator with the local CLI bootstrap, using PostgreSQL
administrator credentials only for this one-time operation:

```powershell
$env:TULONGGIS_DB_ADMIN_USER='postgres'
$env:TULONGGIS_DB_ADMIN_PASSWORD='<postgres-password>'
$env:TULONGGIS_INITIAL_ADMIN_PASSWORD='<temporary-password>'
php scripts\create_initial_admin.php --username=admin --full-name="Barangay Administrator"
```

The script refuses to run once any staff account exists. The created account must
change its temporary password at first sign-in. Do not use default credentials and
do not commit the bootstrap password.

## Provisional Data

Reference data is provisional and subject to barangay confirmation:

- Categories: Environment, Health, Community, Sports
- Offices: Barangay Environment Office, Barangay Health Center, Municipal Agriculture
  Office, Barangay Maintenance Team, Sangguniang Kabataan, Barangay Council

## Mandatory DBA Requirements

Stage 1 satisfies roles/grants, triggers, and functions in part. The capstone DBA
requirements for 1,000,000+ generated records, `EXPLAIN ANALYZE` query optimization,
stored procedures, physical streaming replication, monitoring, failover/promotion,
and recovery remain mandatory later phases. See
`docs/DBA/DBA_REQUIREMENTS.md` and `docs/DBA/DBA_IMPLEMENTATION_PLAN.md`.
