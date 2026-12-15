-- TulongGIS Stage 5 / DBA: least-privilege GRANT and REVOKE model.
-- Apply ONLY after PHP auth and activity layers are refactored to stored procedures.
-- Run connected to the tulonggis database as a superuser:
--   psql -U postgres -d tulonggis -v ON_ERROR_STOP=1 -f database/08_stage5_privileges.sql

\set ON_ERROR_STOP on
SET ROLE tulonggis_owner;

REVOKE ALL ON ALL TABLES IN SCHEMA public FROM PUBLIC;
REVOKE ALL ON ALL SEQUENCES IN SCHEMA public FROM PUBLIC;
REVOKE ALL ON ALL FUNCTIONS IN SCHEMA public FROM PUBLIC;
REVOKE ALL ON ALL PROCEDURES IN SCHEMA public FROM PUBLIC;

-- Remove all direct table CUD privileges from the application role.
REVOKE INSERT, UPDATE, DELETE ON ALL TABLES IN SCHEMA public FROM tulonggis_app;
REVOKE UPDATE (last_login_at, password_hash, password_changed_at, must_change_password, updated_at)
    ON staff_users FROM tulonggis_app;
REVOKE USAGE, SELECT ON ALL SEQUENCES IN SCHEMA public FROM tulonggis_app;

-- Grant read-only SELECT only on application tables (reference counters remain denied).
GRANT SELECT ON
    staff_users,
    activity_categories,
    organizing_offices,
    activities,
    activity_sessions,
    activity_status_history,
    audit_logs,
    activity_posters,
    residents,
    registrations,
    registration_status_history,
    attendance
TO tulonggis_app;

-- Grant EXECUTE only on authorized stored procedures (all CUD goes through these).
GRANT EXECUTE ON PROCEDURE
    public.sp_record_staff_login(bigint),
    public.sp_change_staff_password(bigint, text),
    public.sp_write_audit_log(bigint, text, text, text, bigint, jsonb),
    public.sp_create_activity(text, text, bigint, bigint, text, text, integer, integer, timestamptz, boolean, text, boolean, text, jsonb, bigint, text),
    public.sp_update_activity(bigint, text, text, bigint, bigint, text, text, integer, integer, timestamptz, boolean, text, boolean, jsonb, bigint, text, jsonb),
    public.sp_change_activity_status(bigint, text, text, bigint, text),
    public.sp_submit_registration(bigint, text, text, text, integer, text, boolean, bigint, text),
    public.sp_decide_registration(bigint, text, text, bigint, text),
    public.sp_record_attendance(bigint, text, bigint, text)
TO tulonggis_app;

-- Grant EXECUTE only on authorized read/reporting functions.
GRANT EXECUTE ON FUNCTION
    public.fn_activity_registration_counts(bigint),
    public.fn_lookup_registration_by_reference(text),
    public.fn_list_registrations(bigint, text, text),
    public.fn_dashboard_summary()
TO tulonggis_app;

RESET ROLE;
