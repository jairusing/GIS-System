-- TulongGIS Stage 5 / DBA: stored procedures (all CUD) and read functions.
-- Run connected to the tulonggis database as a superuser:
--   psql -U postgres -d tulonggis -v ON_ERROR_STOP=1 -f database/07_stored_procedures_and_functions.sql

\set ON_ERROR_STOP on
SET ROLE tulonggis_owner;

-- ============================================================================
-- 1. Authentication & Audit Procedures
-- ============================================================================

CREATE OR REPLACE PROCEDURE public.sp_record_staff_login(
    p_user_id bigint
)
LANGUAGE plpgsql
SECURITY DEFINER
SET search_path = pg_catalog, public
AS $$
BEGIN
    IF p_user_id IS NULL OR p_user_id <= 0 THEN
        RAISE EXCEPTION 'Invalid staff user ID.';
    END IF;

    UPDATE public.staff_users
    SET last_login_at = now(),
        updated_at = now()
    WHERE user_id = p_user_id
      AND is_active = TRUE;

    IF NOT FOUND THEN
        RAISE EXCEPTION 'Active staff user % not found.', p_user_id;
    END IF;
END;
$$;

CREATE OR REPLACE PROCEDURE public.sp_change_staff_password(
    p_user_id bigint,
    p_password_hash text
)
LANGUAGE plpgsql
SECURITY DEFINER
SET search_path = pg_catalog, public
AS $$
BEGIN
    IF p_user_id IS NULL OR p_user_id <= 0 THEN
        RAISE EXCEPTION 'Invalid staff user ID.';
    END IF;

    IF p_password_hash IS NULL OR btrim(p_password_hash) = '' THEN
        RAISE EXCEPTION 'Password hash cannot be blank.';
    END IF;

    UPDATE public.staff_users
    SET password_hash = p_password_hash,
        password_changed_at = now(),
        must_change_password = FALSE,
        updated_at = now()
    WHERE user_id = p_user_id
      AND is_active = TRUE;

    IF NOT FOUND THEN
        RAISE EXCEPTION 'Active staff user % not found.', p_user_id;
    END IF;
END;
$$;

CREATE OR REPLACE PROCEDURE public.sp_write_audit_log(
    p_actor_user_id bigint,
    p_actor_username text,
    p_action text,
    p_entity_type text,
    p_entity_id bigint DEFAULT NULL,
    p_details jsonb DEFAULT '{}'::jsonb
)
LANGUAGE plpgsql
SECURITY DEFINER
SET search_path = pg_catalog, public
AS $$
BEGIN
    IF p_actor_username IS NULL OR btrim(p_actor_username) = '' THEN
        RAISE EXCEPTION 'Audit actor username is required.';
    END IF;
    IF p_action IS NULL OR btrim(p_action) = '' THEN
        RAISE EXCEPTION 'Audit action is required.';
    END IF;
    IF p_entity_type IS NULL OR btrim(p_entity_type) = '' THEN
        RAISE EXCEPTION 'Audit entity type is required.';
    END IF;

    INSERT INTO public.audit_logs (
        actor_user_id, actor_username, action, entity_type, entity_id, details
    ) VALUES (
        p_actor_user_id,
        btrim(p_actor_username),
        btrim(p_action),
        btrim(p_entity_type),
        p_entity_id,
        COALESCE(p_details, '{}'::jsonb)
    );
END;
$$;

-- ============================================================================
-- 2. Activity Management Procedures
-- ============================================================================

CREATE OR REPLACE PROCEDURE public.sp_create_activity(
    p_title text,
    p_description text,
    p_category_id bigint,
    p_organizing_office_id bigint,
    p_location text,
    p_participation_type text,
    p_attendee_capacity integer,
    p_volunteer_capacity integer,
    p_registration_deadline timestamptz,
    p_requires_identity_document boolean,
    p_creator_name text,
    p_poster_required boolean,
    p_initial_status text,
    p_sessions jsonb,
    p_actor_user_id bigint,
    p_actor_username text,
    OUT p_activity_id bigint,
    OUT p_reference text,
    OUT p_status text,
    OUT p_created_at timestamptz
)
LANGUAGE plpgsql
SECURITY DEFINER
SET search_path = pg_catalog, public
AS $$
DECLARE
    v_session jsonb;
    v_session_count integer := 0;
BEGIN
    IF p_actor_user_id IS NULL OR p_actor_user_id <= 0 THEN
        RAISE EXCEPTION 'Actor user ID is required.';
    END IF;
    IF p_initial_status NOT IN ('draft', 'published') THEN
        RAISE EXCEPTION 'New activities must start as draft or published.';
    END IF;
    IF p_sessions IS NULL OR jsonb_typeof(p_sessions) <> 'array' OR jsonb_array_length(p_sessions) = 0 THEN
        RAISE EXCEPTION 'At least one activity session is required.';
    END IF;

    INSERT INTO public.activities (
        title, description, category_id, organizing_office_id, location,
        participation_type, attendee_capacity, volunteer_capacity,
        registration_deadline, requires_identity_document, creator_name,
        poster_required, status, created_by_user_id, updated_by_user_id
    ) VALUES (
        btrim(p_title),
        btrim(p_description),
        p_category_id,
        p_organizing_office_id,
        btrim(p_location),
        lower(btrim(p_participation_type)),
        p_attendee_capacity,
        p_volunteer_capacity,
        p_registration_deadline,
        COALESCE(p_requires_identity_document, FALSE),
        NULLIF(btrim(COALESCE(p_creator_name, '')), ''),
        COALESCE(p_poster_required, FALSE),
        p_initial_status,
        p_actor_user_id,
        p_actor_user_id
    )
    RETURNING activity_id, reference, status, created_at
    INTO p_activity_id, p_reference, p_status, p_created_at;

    FOR v_session IN SELECT * FROM jsonb_array_elements(p_sessions) LOOP
        INSERT INTO public.activity_sessions (activity_id, starts_at, ends_at)
        VALUES (
            p_activity_id,
            (v_session->>'starts_at')::timestamptz,
            (v_session->>'ends_at')::timestamptz
        );
        v_session_count := v_session_count + 1;
    END LOOP;

    INSERT INTO public.activity_status_history (
        activity_id, from_status, to_status, note, changed_by_user_id
    ) VALUES (
        p_activity_id, NULL, p_status, NULL, p_actor_user_id
    );

    INSERT INTO public.audit_logs (
        actor_user_id, actor_username, action, entity_type, entity_id, details
    ) VALUES (
        p_actor_user_id,
        btrim(p_actor_username),
        'activity.created',
        'activity',
        p_activity_id,
        jsonb_build_object(
            'reference', p_reference,
            'status', p_status,
            'session_count', v_session_count
        )
    );
END;
$$;

CREATE OR REPLACE PROCEDURE public.sp_update_activity(
    p_activity_id bigint,
    p_title text,
    p_description text,
    p_category_id bigint,
    p_organizing_office_id bigint,
    p_location text,
    p_participation_type text,
    p_attendee_capacity integer,
    p_volunteer_capacity integer,
    p_registration_deadline timestamptz,
    p_requires_identity_document boolean,
    p_creator_name text,
    p_poster_required boolean,
    p_sessions jsonb,
    p_actor_user_id bigint,
    p_actor_username text,
    p_audit_details jsonb DEFAULT '{}'::jsonb
)
LANGUAGE plpgsql
SECURITY DEFINER
SET search_path = pg_catalog, public
AS $$
DECLARE
    v_current public.activities%ROWTYPE;
    v_session jsonb;
BEGIN
    IF p_sessions IS NULL OR jsonb_typeof(p_sessions) <> 'array' OR jsonb_array_length(p_sessions) = 0 THEN
        RAISE EXCEPTION 'At least one activity session is required.';
    END IF;

    SELECT * INTO v_current
    FROM public.activities
    WHERE activity_id = p_activity_id
    FOR UPDATE;

    IF NOT FOUND THEN
        RAISE EXCEPTION 'Activity % not found.', p_activity_id;
    END IF;

    IF v_current.status IN ('cancelled', 'completed') THEN
        RAISE EXCEPTION 'Activity % is % and cannot be edited.', p_activity_id, v_current.status;
    END IF;

    UPDATE public.activities
    SET title = btrim(p_title),
        description = btrim(p_description),
        category_id = p_category_id,
        organizing_office_id = p_organizing_office_id,
        location = btrim(p_location),
        participation_type = lower(btrim(p_participation_type)),
        attendee_capacity = p_attendee_capacity,
        volunteer_capacity = p_volunteer_capacity,
        registration_deadline = p_registration_deadline,
        requires_identity_document = COALESCE(p_requires_identity_document, FALSE),
        creator_name = NULLIF(btrim(COALESCE(p_creator_name, '')), ''),
        poster_required = COALESCE(p_poster_required, FALSE),
        updated_by_user_id = p_actor_user_id
    WHERE activity_id = p_activity_id;

    DELETE FROM public.activity_sessions WHERE activity_id = p_activity_id;

    FOR v_session IN SELECT * FROM jsonb_array_elements(p_sessions) LOOP
        INSERT INTO public.activity_sessions (activity_id, starts_at, ends_at)
        VALUES (
            p_activity_id,
            (v_session->>'starts_at')::timestamptz,
            (v_session->>'ends_at')::timestamptz
        );
    END LOOP;

    INSERT INTO public.audit_logs (
        actor_user_id, actor_username, action, entity_type, entity_id, details
    ) VALUES (
        p_actor_user_id,
        btrim(p_actor_username),
        'activity.updated',
        'activity',
        p_activity_id,
        COALESCE(p_audit_details, '{}'::jsonb) || jsonb_build_object('reference', v_current.reference)
    );
END;
$$;

CREATE OR REPLACE PROCEDURE public.sp_change_activity_status(
    p_activity_id bigint,
    p_to_status text,
    p_note text,
    p_actor_user_id bigint,
    p_actor_username text
)
LANGUAGE plpgsql
SECURITY DEFINER
SET search_path = pg_catalog, public
AS $$
DECLARE
    v_current public.activities%ROWTYPE;
    v_to_status text := lower(btrim(COALESCE(p_to_status, '')));
    v_note text := NULLIF(btrim(COALESCE(p_note, '')), '');
BEGIN
    SELECT * INTO v_current
    FROM public.activities
    WHERE activity_id = p_activity_id
    FOR UPDATE;

    IF NOT FOUND THEN
        RAISE EXCEPTION 'Activity % not found.', p_activity_id;
    END IF;

    UPDATE public.activities
    SET status = v_to_status,
        updated_by_user_id = p_actor_user_id
    WHERE activity_id = p_activity_id;

    INSERT INTO public.activity_status_history (
        activity_id, from_status, to_status, note, changed_by_user_id
    ) VALUES (
        p_activity_id, v_current.status, v_to_status, v_note, p_actor_user_id
    );

    INSERT INTO public.audit_logs (
        actor_user_id, actor_username, action, entity_type, entity_id, details
    ) VALUES (
        p_actor_user_id,
        btrim(p_actor_username),
        'activity.status_changed',
        'activity',
        p_activity_id,
        jsonb_build_object(
            'reference', v_current.reference,
            'from_status', v_current.status,
            'to_status', v_to_status
        )
    );
END;
$$;

-- ============================================================================
-- 3. Stage 5 Registration & Attendance Procedures
-- ============================================================================

CREATE OR REPLACE PROCEDURE public.sp_submit_registration(
    p_activity_id bigint,
    p_full_name text,
    p_contact_number text,
    p_purok_address text,
    p_age integer,
    p_participation_role text,
    p_is_walk_in boolean,
    p_encoded_by_user_id bigint,
    p_encoded_by_username text,
    OUT p_registration_id bigint,
    OUT p_reference text
)
LANGUAGE plpgsql
SECURITY DEFINER
SET search_path = pg_catalog, public
AS $$
DECLARE
    v_activity public.activities%ROWTYPE;
    v_full_name text := btrim(COALESCE(p_full_name, ''));
    v_contact text := btrim(COALESCE(p_contact_number, ''));
    v_norm_contact text := regexp_replace(v_contact, '[^0-9]', '', 'g');
    v_purok text := NULLIF(btrim(COALESCE(p_purok_address, '')), '');
    v_role text := lower(btrim(COALESCE(p_participation_role, '')));
    v_resident_id bigint;
    v_approved_count integer;
    v_capacity integer;
BEGIN
    IF v_full_name = '' THEN
        RAISE EXCEPTION 'Full name is required.';
    END IF;
    IF v_contact = '' OR length(v_norm_contact) < 7 THEN
        RAISE EXCEPTION 'A valid contact number is required.';
    END IF;
    IF v_role NOT IN ('attendee', 'volunteer') THEN
        RAISE EXCEPTION 'Select a valid participation role.';
    END IF;
    IF p_age IS NOT NULL AND (p_age < 1 OR p_age > 120) THEN
        RAISE EXCEPTION 'Age must be between 1 and 120.';
    END IF;

    -- Lock parent activity row so capacity checks are safe under concurrent submissions.
    SELECT * INTO v_activity
    FROM public.activities
    WHERE activity_id = p_activity_id
    FOR UPDATE;

    IF NOT FOUND THEN
        RAISE EXCEPTION 'Activity not found.';
    END IF;
    IF v_activity.status <> 'published' THEN
        RAISE EXCEPTION 'Registration is only open for published activities.';
    END IF;
    IF NOT COALESCE(p_is_walk_in, FALSE)
       AND v_activity.registration_deadline IS NOT NULL
       AND now() > v_activity.registration_deadline THEN
        RAISE EXCEPTION 'Registration deadline has passed.';
    END IF;

    IF (v_role = 'attendee' AND v_activity.participation_type NOT IN ('attendees', 'both'))
       OR (v_role = 'volunteer' AND v_activity.participation_type NOT IN ('volunteers', 'both')) THEN
        RAISE EXCEPTION 'Selected role is not available for this activity.';
    END IF;

    v_capacity := CASE WHEN v_role = 'attendee' THEN v_activity.attendee_capacity ELSE v_activity.volunteer_capacity END;
    IF v_capacity IS NOT NULL THEN
        SELECT count(*)::integer INTO v_approved_count
        FROM public.registrations
        WHERE activity_id = p_activity_id
          AND participation_role = v_role
          AND status = 'approved';

        IF v_approved_count >= v_capacity THEN
            RAISE EXCEPTION 'Registration for % is already full.', v_role;
        END IF;
    END IF;

    INSERT INTO public.residents (
        full_name, contact_number, normalized_contact, purok_address, age
    ) VALUES (
        v_full_name, v_contact, v_norm_contact, v_purok, p_age
    )
    ON CONFLICT (lower(btrim(full_name)), normalized_contact) DO UPDATE
        SET contact_number = EXCLUDED.contact_number,
            purok_address = COALESCE(EXCLUDED.purok_address, public.residents.purok_address),
            age = COALESCE(EXCLUDED.age, public.residents.age),
            updated_at = now()
    RETURNING resident_id INTO v_resident_id;

    BEGIN
        INSERT INTO public.registrations (
            activity_id, resident_id, participation_role, status, is_walk_in, encoded_by_user_id
        ) VALUES (
            p_activity_id, v_resident_id, v_role, 'pending', COALESCE(p_is_walk_in, FALSE), p_encoded_by_user_id
        )
        RETURNING registration_id, reference INTO p_registration_id, p_reference;
    EXCEPTION WHEN unique_violation THEN
        RAISE EXCEPTION 'You already have an active registration for this activity.' USING ERRCODE = '23505';
    END;

    IF COALESCE(p_is_walk_in, FALSE) AND p_encoded_by_user_id IS NOT NULL THEN
        INSERT INTO public.audit_logs (
            actor_user_id, actor_username, action, entity_type, entity_id, details
        ) VALUES (
            p_encoded_by_user_id,
            COALESCE(NULLIF(btrim(COALESCE(p_encoded_by_username, '')), ''), 'staff'),
            'registration.walk_in_created',
            'registration',
            p_registration_id,
            jsonb_build_object(
                'reference', p_reference,
                'activity_id', p_activity_id,
                'participation_role', v_role
            )
        );
    END IF;
END;
$$;

CREATE OR REPLACE PROCEDURE public.sp_decide_registration(
    p_registration_id bigint,
    p_decision text,
    p_note text,
    p_actor_user_id bigint,
    p_actor_username text
)
LANGUAGE plpgsql
SECURITY DEFINER
SET search_path = pg_catalog, public
AS $$
DECLARE
    v_reg public.registrations%ROWTYPE;
    v_decision text := lower(btrim(COALESCE(p_decision, '')));
    v_note text := NULLIF(btrim(COALESCE(p_note, '')), '');
BEGIN
    IF p_actor_user_id IS NULL OR p_actor_user_id <= 0 THEN
        RAISE EXCEPTION 'Staff actor is required.';
    END IF;
    IF v_decision NOT IN ('approved', 'rejected', 'cancelled') THEN
        RAISE EXCEPTION 'Invalid registration decision.';
    END IF;

    SELECT * INTO v_reg
    FROM public.registrations
    WHERE registration_id = p_registration_id
    FOR UPDATE;

    IF NOT FOUND THEN
        RAISE EXCEPTION 'Registration % not found.', p_registration_id;
    END IF;

    -- Lock activity row before capacity check/approval.
    PERFORM 1 FROM public.activities WHERE activity_id = v_reg.activity_id FOR UPDATE;

    UPDATE public.registrations
    SET status = v_decision,
        decision_note = v_note,
        decided_by_user_id = p_actor_user_id,
        decided_at = now()
    WHERE registration_id = p_registration_id;

    INSERT INTO public.audit_logs (
        actor_user_id, actor_username, action, entity_type, entity_id, details
    ) VALUES (
        p_actor_user_id,
        btrim(p_actor_username),
        'registration.' || v_decision,
        'registration',
        p_registration_id,
        jsonb_build_object(
            'reference', v_reg.reference,
            'activity_id', v_reg.activity_id,
            'from_status', v_reg.status,
            'to_status', v_decision
        )
    );
END;
$$;

CREATE OR REPLACE PROCEDURE public.sp_record_attendance(
    p_registration_id bigint,
    p_status text,
    p_actor_user_id bigint,
    p_actor_username text
)
LANGUAGE plpgsql
SECURITY DEFINER
SET search_path = pg_catalog, public
AS $$
DECLARE
    v_status text := lower(btrim(COALESCE(p_status, '')));
BEGIN
    IF p_actor_user_id IS NULL OR p_actor_user_id <= 0 THEN
        RAISE EXCEPTION 'Staff actor is required.';
    END IF;
    IF v_status NOT IN ('present', 'absent') THEN
        RAISE EXCEPTION 'Attendance status must be present or absent.';
    END IF;

    INSERT INTO public.attendance (registration_id, status, recorded_by_user_id)
    VALUES (p_registration_id, v_status, p_actor_user_id)
    ON CONFLICT (registration_id) DO UPDATE
        SET status = EXCLUDED.status,
            recorded_by_user_id = EXCLUDED.recorded_by_user_id,
            recorded_at = now(),
            updated_at = now();

    INSERT INTO public.audit_logs (
        actor_user_id, actor_username, action, entity_type, entity_id, details
    ) VALUES (
        p_actor_user_id,
        btrim(p_actor_username),
        'attendance.recorded',
        'registration',
        p_registration_id,
        jsonb_build_object('status', v_status)
    );
END;
$$;

-- ============================================================================
-- 4. Read / Reporting Stored Functions
-- ============================================================================

CREATE OR REPLACE FUNCTION public.fn_activity_registration_counts(
    p_activity_id bigint DEFAULT NULL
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
    WHERE p_activity_id IS NULL OR a.activity_id = p_activity_id
    GROUP BY a.activity_id;
$$;

CREATE OR REPLACE FUNCTION public.fn_lookup_registration_by_reference(
    p_reference text
)
RETURNS TABLE (
    registration_id bigint,
    reference varchar(20),
    status varchar(20),
    participation_role varchar(20),
    is_walk_in boolean,
    decision_note text,
    created_at timestamptz,
    decided_at timestamptz,
    resident_name varchar(120),
    activity_id bigint,
    activity_reference varchar(15),
    activity_title varchar(120),
    activity_location varchar(160),
    activity_status varchar(20),
    first_starts_at timestamptz
)
LANGUAGE sql
STABLE
AS $$
    SELECT
        r.registration_id,
        r.reference,
        r.status,
        r.participation_role,
        r.is_walk_in,
        r.decision_note,
        r.created_at,
        r.decided_at,
        res.full_name AS resident_name,
        a.activity_id,
        a.reference AS activity_reference,
        a.title AS activity_title,
        a.location AS activity_location,
        a.status AS activity_status,
        (
            SELECT s.starts_at
            FROM public.activity_sessions s
            WHERE s.activity_id = a.activity_id
            ORDER BY s.starts_at, s.session_id
            LIMIT 1
        ) AS first_starts_at
    FROM public.registrations r
    JOIN public.residents res ON res.resident_id = r.resident_id
    JOIN public.activities a ON a.activity_id = r.activity_id
    WHERE upper(btrim(r.reference)) = upper(btrim(COALESCE(p_reference, '')));
$$;

CREATE OR REPLACE FUNCTION public.fn_list_registrations(
    p_activity_id bigint DEFAULT NULL,
    p_status text DEFAULT NULL,
    p_search text DEFAULT NULL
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
LANGUAGE sql
STABLE
AS $$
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
      AND (p_status IS NULL OR btrim(p_status) = '' OR r.status = lower(btrim(p_status)))
      AND (
          p_search IS NULL OR btrim(p_search) = ''
          OR r.reference ILIKE '%' || btrim(p_search) || '%'
          OR res.full_name ILIKE '%' || btrim(p_search) || '%'
          OR res.contact_number ILIKE '%' || btrim(p_search) || '%'
          OR a.title ILIKE '%' || btrim(p_search) || '%'
      )
    ORDER BY
        CASE r.status WHEN 'pending' THEN 0 WHEN 'approved' THEN 1 ELSE 2 END,
        r.created_at DESC,
        r.registration_id DESC;
$$;

CREATE OR REPLACE FUNCTION public.fn_dashboard_summary()
RETURNS TABLE (
    total_activities bigint,
    published_activities bigint,
    draft_activities bigint,
    completed_activities bigint,
    pending_registrations bigint,
    approved_registrations bigint,
    present_count bigint,
    absent_count bigint
)
LANGUAGE sql
STABLE
AS $$
    SELECT
        (SELECT count(*) FROM public.activities),
        (SELECT count(*) FROM public.activities WHERE status = 'published'),
        (SELECT count(*) FROM public.activities WHERE status = 'draft'),
        (SELECT count(*) FROM public.activities WHERE status = 'completed'),
        (SELECT count(*) FROM public.registrations WHERE status = 'pending'),
        (SELECT count(*) FROM public.registrations WHERE status = 'approved'),
        (SELECT count(*) FROM public.attendance WHERE status = 'present'),
        (SELECT count(*) FROM public.attendance WHERE status = 'absent');
$$;

RESET ROLE;
