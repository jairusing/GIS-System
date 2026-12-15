-- TulongGIS DBA Phase 3 (Prepared Only — DO NOT EXECUTE YET)
-- Creates dedicated least-privilege replication role (no table/schema privileges).
-- Pass password via psql variable at execution time; never store it in files:
--   psql -h 127.0.0.1 -p 5432 -U postgres -d postgres -v ON_ERROR_STOP=1 -v rep_password="<generated>" -f database/12_phase3_create_replicator.sql

\set ON_ERROR_STOP on

SELECT format(
    'CREATE ROLE tulonggis_replicator WITH LOGIN REPLICATION NOSUPERUSER NOCREATEDB NOCREATEROLE PASSWORD %L',
    :'rep_password'
)
WHERE NOT EXISTS (SELECT 1 FROM pg_roles WHERE rolname = 'tulonggis_replicator')\gexec

SELECT format(
    'ALTER ROLE tulonggis_replicator WITH LOGIN REPLICATION NOSUPERUSER NOCREATEDB NOCREATEROLE PASSWORD %L',
    :'rep_password'
)\gexec
