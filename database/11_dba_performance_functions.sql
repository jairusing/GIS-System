-- TulongGIS DBA Performance Optimization: Paginated registration listing, trigram-friendly
-- search, lightweight activity filter options, and batched activity registration counts.
-- Preserves all 1M+ rows and tulonggis_app least-privilege permissions.
--
-- Run as superuser:
--   psql -h 127.0.0.1 -p 5432 -U postgres -d tulonggis --single-transaction -v ON_ERROR_STOP=1 -f database/11_dba_performance_functions.sql

\set ON_ERROR_STOP on
SET ROLE tulonggis_owner;

-- Support fast default ordering when status filter is "All statuses" (p_status IS NULL).
CREATE INDEX IF NOT EXISTS idx_registrations_created_desc
    ON public.registrations (created_at DESC, registration_id DESC);

DROP FUNCTION IF EXISTS public.fn_list_registrations(bigint, text, text);

CREATE OR REPLACE FUNCTION public.fn_list_registrations(
    p_activity_id bigint DEFAULT NULL,
    p_status text DEFAULT NULL,
    p_search text DEFAULT NULL,
    p_limit integer DEFAULT 25,
    p_offset integer DEFAULT 0
)
RETURNS TABLE (
    registration_id bigint,
    reference varchar(20),
    activity_id bigint,
    activity_reference varchar(15),
    activity_title varchar(120),
    resident_id bigint,
    resident_name varchar(120),
    contact_number varchar(30),
    purok_address varchar(160),
    age smallint,
    participation_role varchar(20),
    status varchar(20),
    is_walk_in boolean,
    decision_note text,
    decided_at timestamptz,
    created_at timestamptz
)
LANGUAGE plpgsql
STABLE
AS $$
DECLARE
    v_status text := NULLIF(lower(btrim(COALESCE(p_status, ''))), '');
    v_search text := NULLIF(btrim(COALESCE(p_search, '')), '');
    v_limit integer := GREATEST(1, LEAST(COALESCE(p_limit, 25), 100));
    v_offset integer := GREATEST(0, COALESCE(p_offset, 0));
BEGIN
    IF v_search IS NULL THEN
        RETURN QUERY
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
        WHERE (p_activity_id IS NULL OR r.activity_id = p_activity_id)
          AND (v_status IS NULL OR r.status = v_status)
        ORDER BY r.created_at DESC, r.registration_id DESC
        LIMIT v_limit OFFSET v_offset;
    ELSE
        RETURN QUERY
        WITH matched AS (
            SELECT r1.registration_id
            FROM public.registrations r1
            WHERE r1.reference ILIKE '%' || v_search || '%'
            UNION
            SELECT r2.registration_id
            FROM public.registrations r2
            JOIN public.residents res2 ON res2.resident_id = r2.resident_id
            WHERE res2.full_name ILIKE '%' || v_search || '%'
               OR res2.contact_number ILIKE '%' || v_search || '%'
            UNION
            SELECT r3.registration_id
            FROM public.registrations r3
            JOIN public.activities a3 ON a3.activity_id = r3.activity_id
            WHERE a3.title ILIKE '%' || v_search || '%'
        )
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
        FROM matched m
        JOIN public.registrations r ON r.registration_id = m.registration_id
        JOIN public.residents res ON res.resident_id = r.resident_id
        JOIN public.activities a ON a.activity_id = r.activity_id
        WHERE (p_activity_id IS NULL OR r.activity_id = p_activity_id)
          AND (v_status IS NULL OR r.status = v_status)
        ORDER BY r.created_at DESC, r.registration_id DESC
        LIMIT v_limit OFFSET v_offset;
    END IF;
END;
$$;

CREATE OR REPLACE FUNCTION public.fn_count_registrations(
    p_activity_id bigint DEFAULT NULL,
    p_status text DEFAULT NULL,
    p_search text DEFAULT NULL
)
RETURNS bigint
LANGUAGE plpgsql
STABLE
AS $$
DECLARE
    v_status text := NULLIF(lower(btrim(COALESCE(p_status, ''))), '');
    v_search text := NULLIF(btrim(COALESCE(p_search, '')), '');
    v_total bigint;
BEGIN
    IF v_search IS NULL THEN
        SELECT count(*) INTO v_total
        FROM public.registrations r
        WHERE (p_activity_id IS NULL OR r.activity_id = p_activity_id)
          AND (v_status IS NULL OR r.status = v_status);
        RETURN v_total;
    END IF;

    WITH matched AS (
        SELECT r1.registration_id
        FROM public.registrations r1
        WHERE r1.reference ILIKE '%' || v_search || '%'
        UNION
        SELECT r2.registration_id
        FROM public.registrations r2
        JOIN public.residents res2 ON res2.resident_id = r2.resident_id
        WHERE res2.full_name ILIKE '%' || v_search || '%'
           OR res2.contact_number ILIKE '%' || v_search || '%'
        UNION
        SELECT r3.registration_id
        FROM public.registrations r3
        JOIN public.activities a3 ON a3.activity_id = r3.activity_id
        WHERE a3.title ILIKE '%' || v_search || '%'
    )
    SELECT count(*) INTO v_total
    FROM matched m
    JOIN public.registrations r ON r.registration_id = m.registration_id
    WHERE (p_activity_id IS NULL OR r.activity_id = p_activity_id)
      AND (v_status IS NULL OR r.status = v_status);

    RETURN v_total;
END;
$$;

CREATE OR REPLACE FUNCTION public.fn_activity_filter_options(
    p_limit integer DEFAULT 100
)
RETURNS TABLE (
    activity_id bigint,
    reference varchar(15),
    title varchar(120),
    status varchar(20)
)
LANGUAGE sql
STABLE
AS $$
    SELECT a.activity_id, a.reference, a.title, a.status
    FROM public.activities a
    ORDER BY a.activity_id DESC
    LIMIT GREATEST(1, LEAST(COALESCE(p_limit, 100), 500));
$$;

CREATE OR REPLACE FUNCTION public.fn_activity_registration_counts_batch(
    p_activity_ids bigint[]
)
RETURNS TABLE (
    activity_id bigint,
    attendees_approved bigint,
    attendees_pending bigint,
    attendees_remaining integer,
    volunteers_approved bigint,
    volunteers_pending bigint,
    volunteers_remaining integer,
    is_registration_open boolean
)
LANGUAGE sql
STABLE
AS $$
    SELECT
        a.activity_id,
        count(r.registration_id) FILTER (WHERE r.participation_role = 'attendee' AND r.status = 'approved') AS attendees_approved,
        count(r.registration_id) FILTER (WHERE r.participation_role = 'attendee' AND r.status = 'pending') AS attendees_pending,
        CASE
            WHEN a.attendee_capacity IS NULL THEN NULL
            ELSE GREATEST(0, a.attendee_capacity - count(r.registration_id) FILTER (WHERE r.participation_role = 'attendee' AND r.status = 'approved')::integer)
        END AS attendees_remaining,
        count(r.registration_id) FILTER (WHERE r.participation_role = 'volunteer' AND r.status = 'approved') AS volunteers_approved,
        count(r.registration_id) FILTER (WHERE r.participation_role = 'volunteer' AND r.status = 'pending') AS volunteers_pending,
        CASE
            WHEN a.volunteer_capacity IS NULL THEN NULL
            ELSE GREATEST(0, a.volunteer_capacity - count(r.registration_id) FILTER (WHERE r.participation_role = 'volunteer' AND r.status = 'approved')::integer)
        END AS volunteers_remaining,
        (
            a.status = 'published'
            AND (a.registration_deadline IS NULL OR now() <= a.registration_deadline)
            AND (
                (a.participation_type IN ('attendees', 'both')
                    AND (a.attendee_capacity IS NULL OR count(r.registration_id) FILTER (WHERE r.participation_role = 'attendee' AND r.status = 'approved') < a.attendee_capacity))
                OR
                (a.participation_type IN ('volunteers', 'both')
                    AND (a.volunteer_capacity IS NULL OR count(r.registration_id) FILTER (WHERE r.participation_role = 'volunteer' AND r.status = 'approved') < a.volunteer_capacity))
            )
        ) AS is_registration_open
    FROM public.activities a
    LEFT JOIN public.registrations r ON r.activity_id = a.activity_id
    WHERE a.activity_id = ANY(COALESCE(p_activity_ids, ARRAY[]::bigint[]))
    GROUP BY a.activity_id;
$$;

REVOKE ALL ON FUNCTION public.fn_list_registrations(bigint, text, text, integer, integer) FROM PUBLIC;
REVOKE ALL ON FUNCTION public.fn_count_registrations(bigint, text, text) FROM PUBLIC;
REVOKE ALL ON FUNCTION public.fn_activity_filter_options(integer) FROM PUBLIC;
REVOKE ALL ON FUNCTION public.fn_activity_registration_counts_batch(bigint[]) FROM PUBLIC;

GRANT EXECUTE ON FUNCTION
    public.fn_list_registrations(bigint, text, text, integer, integer),
    public.fn_count_registrations(bigint, text, text),
    public.fn_activity_filter_options(integer),
    public.fn_activity_registration_counts_batch(bigint[])
TO tulonggis_app;

RESET ROLE;

ANALYZE public.registrations;
