-- TulongGIS DBA Phase 4 / Defense Preparation
-- Additive migration: operational dashboard summary & pending-registration preview
-- excluding [DBA-SYNTHETIC] scale-test activities and their registrations.

SET search_path = public;

CREATE OR REPLACE FUNCTION public.fn_operational_dashboard_summary()
RETURNS TABLE(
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
AS $function$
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
        (
            SELECT count(*)
            FROM public.registrations r
            JOIN public.activities a ON a.activity_id = r.activity_id
            WHERE a.title LIKE '[DBA-SYNTHETIC]%'
        );
$function$;

CREATE OR REPLACE FUNCTION public.fn_list_operational_pending_registrations(p_limit integer DEFAULT 5)
RETURNS TABLE(
    registration_id bigint,
    reference character varying,
    activity_id bigint,
    activity_reference character varying,
    activity_title character varying,
    resident_id bigint,
    resident_name character varying,
    contact_number character varying,
    purok_address character varying,
    age smallint,
    participation_role character varying,
    status character varying,
    is_walk_in boolean,
    decision_note text,
    decided_at timestamp with time zone,
    created_at timestamp with time zone
)
LANGUAGE sql
STABLE
AS $function$
    SELECT
        r.registration_id,
        r.reference,
        a.activity_id,
        a.reference AS activity_reference,
        a.title AS activity_title,
        res.resident_id,
        res.full_name AS resident_name,
        res.contact_number,
        res.purok_address,
        res.age,
        r.participation_role,
        r.status,
        r.is_walk_in,
        r.decision_note,
        r.decided_at,
        r.created_at
    FROM public.registrations r
    JOIN public.residents res ON res.resident_id = r.resident_id
    JOIN public.activities a ON a.activity_id = r.activity_id
    WHERE r.status = 'pending'
      AND a.title NOT LIKE '[DBA-SYNTHETIC]%'
    ORDER BY r.created_at DESC, r.registration_id DESC
    LIMIT GREATEST(1, LEAST(COALESCE(p_limit, 5), 25));
$function$;

ALTER FUNCTION public.fn_operational_dashboard_summary() OWNER TO tulonggis_owner;
ALTER FUNCTION public.fn_list_operational_pending_registrations(integer) OWNER TO tulonggis_owner;

REVOKE ALL ON FUNCTION public.fn_operational_dashboard_summary() FROM PUBLIC;
REVOKE ALL ON FUNCTION public.fn_list_operational_pending_registrations(integer) FROM PUBLIC;

GRANT EXECUTE ON FUNCTION public.fn_operational_dashboard_summary() TO tulonggis_app;
GRANT EXECUTE ON FUNCTION public.fn_list_operational_pending_registrations(integer) TO tulonggis_app;
