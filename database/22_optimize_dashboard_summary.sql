-- TulongGIS Migration 22: Optimize fn_operational_dashboard_summary()
-- Replaces the 1,000,000-row synthetic registration join with pg_class.reltuples minus operational count.
-- Run with: psql -h 127.0.0.1 -p 5432 -U postgres -d tulonggis --single-transaction -v ON_ERROR_STOP=1 -f database/22_optimize_dashboard_summary.sql

CREATE OR REPLACE FUNCTION public.fn_operational_dashboard_summary()
RETURNS TABLE (
    total_activities bigint,
    published_activities bigint,
    draft_activities bigint,
    completed_activities bigint,
    pending_registrations bigint,
    approved_registrations bigint,
    present_count bigint,
    absent_count bigint,
    dba_synthetic_activities bigint,
    dba_synthetic_registrations bigint
)
LANGUAGE sql
STABLE
AS $$
    SELECT
        (SELECT count(*) FROM public.activities WHERE title NOT LIKE '[DBA-SYNTHETIC]%'),
        (SELECT count(*) FROM public.activities WHERE status = 'published' AND title NOT LIKE '[DBA-SYNTHETIC]%'),
        (SELECT count(*) FROM public.activities WHERE status = 'draft' AND title NOT LIKE '[DBA-SYNTHETIC]%'),
        (SELECT count(*) FROM public.activities WHERE status = 'completed' AND title NOT LIKE '[DBA-SYNTHETIC]%'),
        (
            SELECT count(*)
            FROM public.registrations r
            JOIN public.activities a ON a.activity_id = r.activity_id
            WHERE r.status = 'pending'
              AND a.title NOT LIKE '[DBA-SYNTHETIC]%'
        ),
        (
            SELECT count(*)
            FROM public.registrations r
            JOIN public.activities a ON a.activity_id = r.activity_id
            WHERE r.status = 'approved'
              AND a.title NOT LIKE '[DBA-SYNTHETIC]%'
        ),
        (
            SELECT count(*)
            FROM public.attendance att
            JOIN public.registrations r ON r.registration_id = att.registration_id
            JOIN public.activities a ON a.activity_id = r.activity_id
            WHERE att.status = 'present'
              AND a.title NOT LIKE '[DBA-SYNTHETIC]%'
        ),
        (
            SELECT count(*)
            FROM public.attendance att
            JOIN public.registrations r ON r.registration_id = att.registration_id
            JOIN public.activities a ON a.activity_id = r.activity_id
            WHERE att.status = 'absent'
              AND a.title NOT LIKE '[DBA-SYNTHETIC]%'
        ),
        (SELECT count(*) FROM public.activities WHERE title LIKE '[DBA-SYNTHETIC]%'),
        GREATEST(
            0::bigint,
            (
                SELECT c.reltuples::bigint
                FROM pg_catalog.pg_class c
                JOIN pg_catalog.pg_namespace n ON n.oid = c.relnamespace
                WHERE n.nspname = 'public'
                  AND c.relname = 'registrations'
            ) - (
                SELECT count(*)
                FROM public.registrations r
                JOIN public.activities a ON a.activity_id = r.activity_id
                WHERE a.title NOT LIKE '[DBA-SYNTHETIC]%'
            )
        );
$$;

ALTER FUNCTION public.fn_operational_dashboard_summary() OWNER TO tulonggis_owner;
REVOKE ALL ON FUNCTION public.fn_operational_dashboard_summary() FROM PUBLIC;
GRANT EXECUTE ON FUNCTION public.fn_operational_dashboard_summary() TO tulonggis_app;
