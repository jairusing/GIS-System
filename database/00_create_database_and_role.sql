-- TulongGIS Stage 1: create database and roles.
-- Run as a PostgreSQL superuser connected to the postgres database:
--   psql -U postgres -d postgres -v app_password="<password>" -f database/00_create_database_and_role.sql
--
-- tulonggis_owner owns schema objects and SECURITY DEFINER functions.
-- tulonggis_app is the least-privilege application login.

\set ON_ERROR_STOP on

SELECT 'CREATE ROLE tulonggis_owner NOLOGIN NOSUPERUSER NOCREATEDB NOCREATEROLE'
WHERE NOT EXISTS (SELECT 1 FROM pg_roles WHERE rolname = 'tulonggis_owner')\gexec

SELECT format(
    'CREATE ROLE tulonggis_app LOGIN PASSWORD %L NOSUPERUSER NOCREATEDB NOCREATEROLE',
    :'app_password'
)
WHERE NOT EXISTS (SELECT 1 FROM pg_roles WHERE rolname = 'tulonggis_app')\gexec

SELECT format(
    'ALTER ROLE tulonggis_app WITH LOGIN PASSWORD %L NOSUPERUSER NOCREATEDB NOCREATEROLE',
    :'app_password'
)\gexec

ALTER ROLE tulonggis_owner SET timezone TO 'Asia/Manila';
ALTER ROLE tulonggis_app SET timezone TO 'Asia/Manila';
ALTER ROLE tulonggis_app SET search_path TO public, pg_catalog;

SELECT 'CREATE DATABASE tulonggis OWNER tulonggis_owner'
WHERE NOT EXISTS (SELECT 1 FROM pg_database WHERE datname = 'tulonggis')\gexec

ALTER DATABASE tulonggis OWNER TO tulonggis_owner;
ALTER DATABASE tulonggis SET timezone TO 'Asia/Manila';
REVOKE ALL ON DATABASE tulonggis FROM PUBLIC;
GRANT CONNECT ON DATABASE tulonggis TO tulonggis_owner;
GRANT CONNECT ON DATABASE tulonggis TO tulonggis_app;
