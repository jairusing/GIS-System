-- TulongGIS Stage 1: least-privilege grants.
-- Run connected to the tulonggis database as a superuser:
--   psql -U postgres -d tulonggis -f database/05_privileges.sql

\set ON_ERROR_STOP on
SET ROLE tulonggis_owner;

REVOKE ALL ON SCHEMA public FROM PUBLIC;
GRANT USAGE ON SCHEMA public TO tulonggis_app;
REVOKE CREATE ON SCHEMA public FROM tulonggis_app;

REVOKE ALL ON ALL TABLES IN SCHEMA public FROM PUBLIC;
REVOKE ALL ON ALL SEQUENCES IN SCHEMA public FROM PUBLIC;
REVOKE ALL ON ALL FUNCTIONS IN SCHEMA public FROM PUBLIC;

GRANT SELECT ON staff_users TO tulonggis_app;
GRANT UPDATE (last_login_at, password_hash, password_changed_at, must_change_password, updated_at)
    ON staff_users TO tulonggis_app;

GRANT SELECT ON activity_categories TO tulonggis_app;
GRANT SELECT ON organizing_offices TO tulonggis_app;

GRANT SELECT ON activities TO tulonggis_app;
GRANT INSERT, UPDATE ON activities TO tulonggis_app;

GRANT SELECT, INSERT, UPDATE, DELETE ON activity_sessions TO tulonggis_app;

GRANT SELECT, INSERT ON activity_status_history TO tulonggis_app;

GRANT SELECT, INSERT ON audit_logs TO tulonggis_app;

GRANT SELECT, INSERT, UPDATE, DELETE ON activity_posters TO tulonggis_app;

GRANT USAGE, SELECT ON ALL SEQUENCES IN SCHEMA public TO tulonggis_app;

RESET ROLE;
