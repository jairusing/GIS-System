-- TulongGIS Stage 1 verification.
-- Runs inside a transaction and rolls everything back.
--   psql -U postgres -d tulonggis -v ON_ERROR_STOP=1 -f database/verify_stage1.sql

\set ON_ERROR_STOP on
BEGIN;
SET LOCAL ROLE tulonggis_owner;

INSERT INTO staff_users (username, full_name, password_hash, role, must_change_password)
VALUES
    ('stage1_verify_admin', 'Stage 1 Verify Admin', 'not-a-real-hash', 'administrator', true),
    ('stage1_verify_audit', 'Stage 1 Verify Audit', 'not-a-real-hash', 'coordinator', true)
ON CONFLICT (username) DO NOTHING;

SELECT user_id AS test_user_id
FROM staff_users
WHERE username = 'stage1_verify_admin' \gset

SELECT category_id AS test_category_id
FROM activity_categories
WHERE name = 'Environment' \gset

SELECT office_id AS test_office_id
FROM organizing_offices
WHERE name = 'Barangay Council' \gset

SELECT public.fn_next_activity_reference(2099) AS ref_2099_1 \gset
SELECT public.fn_next_activity_reference(2099) AS ref_2099_2 \gset
SELECT public.fn_next_activity_reference(2100) AS ref_2100_1 \gset

SELECT CASE
    WHEN :'ref_2099_1' = 'ACT-2099-0001'
     AND :'ref_2099_2' = 'ACT-2099-0002'
     AND :'ref_2100_1' = 'ACT-2100-0001'
    THEN 'ok'
    ELSE (1 / (random() * 0)::int)::text
END AS reference_helper_check;

DO $$
BEGIN
    INSERT INTO public.activity_reference_counters (reference_year, last_number)
    VALUES (2098, 9999)
    ON CONFLICT (reference_year) DO UPDATE SET last_number = 9999;

    BEGIN
        PERFORM public.fn_next_activity_reference(2098);
        RAISE EXCEPTION 'Expected the reference counter overflow to fail.';
    EXCEPTION WHEN check_violation THEN
        NULL;
    END;
END;
$$;

SET LOCAL ROLE tulonggis_app;

SELECT CASE
    WHEN current_setting('TimeZone') = 'Asia/Manila' THEN 'ok'
    ELSE (1 / (random() * 0)::int)::text
END AS timezone_check;

INSERT INTO activities (
    title, description, category_id, organizing_office_id, location,
    participation_type, attendee_capacity, registration_deadline,
    requires_identity_document, creator_name, poster_required, status,
    created_by_user_id, updated_by_user_id
) VALUES (
    'Stage 1 Draft Activity', 'Verification activity', :test_category_id, :test_office_id,
    'Barangay Hall', 'attendees', 20, now() + interval '7 days',
    false, 'Stage 1 Verifier', false, 'draft', :test_user_id, :test_user_id
)
RETURNING activity_id AS draft_activity_id, reference AS draft_reference \gset

INSERT INTO activity_sessions (activity_id, starts_at, ends_at)
VALUES (:draft_activity_id, now() + interval '14 days', now() + interval '14 days 2 hours');

INSERT INTO activity_status_history (activity_id, from_status, to_status, changed_by_user_id)
VALUES (:draft_activity_id, NULL, 'draft', :test_user_id);

INSERT INTO audit_logs (actor_user_id, actor_username, action, entity_type, entity_id, details)
VALUES (:test_user_id, 'stage1_verify_admin', 'activity_created', 'activity', :draft_activity_id, '{"verification": true}'::jsonb);

INSERT INTO activity_posters (
    activity_id, storage_key, original_name, mime_type, size_bytes, uploaded_by_user_id
) VALUES (
    :draft_activity_id, 'stage1/verify/draft.jpg', 'draft.jpg', 'image/jpeg', 128, :test_user_id
);

SET CONSTRAINTS ALL IMMEDIATE;

SELECT CASE
    WHEN :'draft_reference' ~ '^ACT-[0-9]{4}-[0-9]{4}$' THEN 'ok'
    ELSE (1 / (random() * 0)::int)::text
END AS draft_reference_check;

SELECT CASE
    WHEN (SELECT count(*) FROM activity_status_history
          WHERE activity_id = :draft_activity_id AND from_status IS NULL) = 1
    THEN 'ok'
    ELSE (1 / (random() * 0)::int)::text
END AS draft_initial_history_check;

SET CONSTRAINTS ALL DEFERRED;

INSERT INTO activities (
    title, description, category_id, organizing_office_id, location,
    participation_type, attendee_capacity, registration_deadline,
    requires_identity_document, creator_name, poster_required, status,
    created_by_user_id, updated_by_user_id
) VALUES (
    'Stage 1 Published Activity', 'Direct publish verification', :test_category_id, :test_office_id,
    'Barangay Hall', 'both', 30, now() + interval '8 days',
    false, NULL, false, 'published', :test_user_id, :test_user_id
)
RETURNING activity_id AS published_activity_id \gset

INSERT INTO activity_sessions (activity_id, starts_at, ends_at)
VALUES (:published_activity_id, now() + interval '15 days', now() + interval '15 days 3 hours');

INSERT INTO activity_status_history (activity_id, from_status, to_status, changed_by_user_id)
VALUES (:published_activity_id, NULL, 'published', :test_user_id);

SET CONSTRAINTS ALL IMMEDIATE;

SELECT CASE
    WHEN (SELECT to_status FROM activity_status_history
          WHERE activity_id = :published_activity_id AND from_status IS NULL) = 'published'
    THEN 'ok'
    ELSE (1 / (random() * 0)::int)::text
END AS direct_publish_history_check;

SET CONSTRAINTS ALL DEFERRED;

INSERT INTO activities (
    title, description, category_id, organizing_office_id, location,
    participation_type, attendee_capacity, registration_deadline,
    requires_identity_document, creator_name, poster_required, status,
    created_by_user_id, updated_by_user_id
) VALUES (
    'Stage 1 Transition Activity', 'Draft then publish verification', :test_category_id, :test_office_id,
    'Barangay Hall', 'volunteers', NULL, now() + interval '9 days',
    false, NULL, false, 'draft', :test_user_id, :test_user_id
)
RETURNING activity_id AS transition_activity_id \gset

INSERT INTO activity_sessions (activity_id, starts_at, ends_at)
VALUES (:transition_activity_id, now() + interval '16 days', now() + interval '16 days 2 hours');

INSERT INTO activity_status_history (activity_id, from_status, to_status, changed_by_user_id)
VALUES (:transition_activity_id, NULL, 'draft', :test_user_id);

UPDATE activities
SET status = 'published', updated_by_user_id = :test_user_id
WHERE activity_id = :transition_activity_id;

INSERT INTO activity_status_history (activity_id, from_status, to_status, changed_by_user_id)
VALUES (:transition_activity_id, 'draft', 'published', :test_user_id);

SET CONSTRAINTS ALL IMMEDIATE;

SELECT CASE
    WHEN (SELECT to_status FROM activity_status_history
          WHERE activity_id = :transition_activity_id AND from_status IS NULL) = 'draft'
     AND (SELECT count(*) FROM activity_status_history
          WHERE activity_id = :transition_activity_id AND from_status IS NULL) = 1
    THEN 'ok'
    ELSE (1 / (random() * 0)::int)::text
END AS draft_then_publish_history_check;

SET CONSTRAINTS ALL DEFERRED;

INSERT INTO activities (
    title, description, category_id, organizing_office_id, location,
    participation_type, attendee_capacity, registration_deadline,
    requires_identity_document, creator_name, poster_required, status,
    created_by_user_id, updated_by_user_id
) VALUES (
    'Stage 1 Completed Activity', 'Terminal state verification', :test_category_id, :test_office_id,
    'Barangay Hall', 'attendees', 10, now() + interval '10 days',
    false, NULL, false, 'published', :test_user_id, :test_user_id
)
RETURNING activity_id AS completed_activity_id \gset

INSERT INTO activity_sessions (activity_id, starts_at, ends_at)
VALUES (:completed_activity_id, now() + interval '17 days', now() + interval '17 days 2 hours');

INSERT INTO activity_status_history (activity_id, from_status, to_status, changed_by_user_id)
VALUES (:completed_activity_id, NULL, 'published', :test_user_id);

SET CONSTRAINTS ALL IMMEDIATE;

UPDATE activities
SET status = 'completed', updated_by_user_id = :test_user_id
WHERE activity_id = :completed_activity_id;

INSERT INTO activity_status_history (activity_id, from_status, to_status, changed_by_user_id)
VALUES (:completed_activity_id, 'published', 'completed', :test_user_id);

DO $$
DECLARE
    v_user_id bigint;
    v_category_id bigint;
    v_office_id bigint;
    v_activity_id bigint;
    v_failed boolean;
BEGIN
    SELECT user_id INTO v_user_id FROM public.staff_users WHERE username = 'stage1_verify_admin';
    SELECT category_id INTO v_category_id FROM public.activity_categories WHERE name = 'Environment';
    SELECT office_id INTO v_office_id FROM public.organizing_offices WHERE name = 'Barangay Council';

    SET CONSTRAINTS ALL DEFERRED;
    v_failed := false;
    BEGIN
        INSERT INTO public.activities (
            title, description, category_id, organizing_office_id, location,
            participation_type, attendee_capacity, status, created_by_user_id, updated_by_user_id
        ) VALUES (
            'Stage 1 Invalid Transition', 'Invalid transition verification', v_category_id, v_office_id,
            'Barangay Hall', 'attendees', 5, 'draft', v_user_id, v_user_id
        ) RETURNING activity_id INTO v_activity_id;
        INSERT INTO public.activity_sessions (activity_id, starts_at, ends_at)
        VALUES (v_activity_id, now() + interval '20 days', now() + interval '20 days 1 hour');
        INSERT INTO public.activity_status_history (activity_id, from_status, to_status, changed_by_user_id)
        VALUES (v_activity_id, NULL, 'draft', v_user_id);
        SET CONSTRAINTS ALL IMMEDIATE;
        UPDATE public.activities SET status = 'completed' WHERE activity_id = v_activity_id;
    EXCEPTION WHEN OTHERS THEN
        v_failed := true;
    END;
    IF NOT v_failed THEN
        RAISE EXCEPTION 'Expected draft-to-completed transition to fail.';
    END IF;

    SET CONSTRAINTS ALL DEFERRED;
    v_failed := false;
    BEGIN
        INSERT INTO public.activities (
            title, description, category_id, organizing_office_id, location,
            participation_type, attendee_capacity, status, created_by_user_id, updated_by_user_id
        ) VALUES (
            'Stage 1 Missing History', 'Missing history verification', v_category_id, v_office_id,
            'Barangay Hall', 'attendees', 5, 'draft', v_user_id, v_user_id
        ) RETURNING activity_id INTO v_activity_id;
        INSERT INTO public.activity_sessions (activity_id, starts_at, ends_at)
        VALUES (v_activity_id, now() + interval '21 days', now() + interval '21 days 1 hour');
        SET CONSTRAINTS ALL IMMEDIATE;
    EXCEPTION WHEN OTHERS THEN
        v_failed := true;
    END;
    IF NOT v_failed THEN
        RAISE EXCEPTION 'Expected missing initial history to fail.';
    END IF;

    SET CONSTRAINTS ALL DEFERRED;
    v_failed := false;
    BEGIN
        INSERT INTO public.activities (
            title, description, category_id, organizing_office_id, location,
            participation_type, attendee_capacity, status, created_by_user_id, updated_by_user_id
        ) VALUES (
            'Stage 1 Wrong Initial History', 'Wrong initial status verification', v_category_id, v_office_id,
            'Barangay Hall', 'attendees', 5, 'draft', v_user_id, v_user_id
        ) RETURNING activity_id INTO v_activity_id;
        INSERT INTO public.activity_sessions (activity_id, starts_at, ends_at)
        VALUES (v_activity_id, now() + interval '22 days', now() + interval '22 days 1 hour');
        INSERT INTO public.activity_status_history (activity_id, from_status, to_status, changed_by_user_id)
        VALUES (v_activity_id, NULL, 'published', v_user_id);
        SET CONSTRAINTS ALL IMMEDIATE;
    EXCEPTION WHEN OTHERS THEN
        v_failed := true;
    END;
    IF NOT v_failed THEN
        RAISE EXCEPTION 'Expected a mismatched initial history to fail.';
    END IF;

    SET CONSTRAINTS ALL DEFERRED;
    v_failed := false;
    BEGIN
        INSERT INTO public.activities (
            title, description, category_id, organizing_office_id, location,
            participation_type, attendee_capacity, status, created_by_user_id, updated_by_user_id
        ) VALUES (
            'Stage 1 Missing Session', 'Missing session verification', v_category_id, v_office_id,
            'Barangay Hall', 'attendees', 5, 'draft', v_user_id, v_user_id
        ) RETURNING activity_id INTO v_activity_id;
        INSERT INTO public.activity_status_history (activity_id, from_status, to_status, changed_by_user_id)
        VALUES (v_activity_id, NULL, 'draft', v_user_id);
        SET CONSTRAINTS ALL IMMEDIATE;
    EXCEPTION WHEN OTHERS THEN
        v_failed := true;
    END;
    IF NOT v_failed THEN
        RAISE EXCEPTION 'Expected an activity without sessions to fail.';
    END IF;

    v_failed := false;
    BEGIN
        INSERT INTO public.activities (
            title, description, category_id, organizing_office_id, location,
            participation_type, attendee_capacity, status, created_by_user_id, updated_by_user_id
        ) VALUES (
            'Stage 1 Duplicate History', 'Duplicate initial history verification', v_category_id, v_office_id,
            'Barangay Hall', 'attendees', 5, 'draft', v_user_id, v_user_id
        ) RETURNING activity_id INTO v_activity_id;
        INSERT INTO public.activity_sessions (activity_id, starts_at, ends_at)
        VALUES (v_activity_id, now() + interval '23 days', now() + interval '23 days 1 hour');
        INSERT INTO public.activity_status_history (activity_id, from_status, to_status, changed_by_user_id)
        VALUES (v_activity_id, NULL, 'draft', v_user_id);
        INSERT INTO public.activity_status_history (activity_id, from_status, to_status, changed_by_user_id)
        VALUES (v_activity_id, NULL, 'draft', v_user_id);
    EXCEPTION WHEN unique_violation THEN
        v_failed := true;
    END;
    IF NOT v_failed THEN
        RAISE EXCEPTION 'Expected duplicate initial history to fail.';
    END IF;
END;
$$;

DO $$
DECLARE
    v_user_id bigint;
    v_activity_id bigint;
    v_failed boolean;
BEGIN
    SELECT user_id INTO v_user_id FROM public.staff_users WHERE username = 'stage1_verify_admin';
    SELECT activity_id INTO v_activity_id FROM public.activities WHERE title = 'Stage 1 Completed Activity';

    v_failed := false;
    BEGIN
        UPDATE public.activities SET title = 'Should Not Change' WHERE activity_id = v_activity_id;
    EXCEPTION WHEN OTHERS THEN
        v_failed := true;
    END;
    IF NOT v_failed THEN
        RAISE EXCEPTION 'Expected a completed activity update to fail.';
    END IF;

    v_failed := false;
    BEGIN
        INSERT INTO public.activity_sessions (activity_id, starts_at, ends_at)
        VALUES (v_activity_id, now() + interval '30 days', now() + interval '30 days 1 hour');
    EXCEPTION WHEN OTHERS THEN
        v_failed := true;
    END;
    IF NOT v_failed THEN
        RAISE EXCEPTION 'Expected a completed activity session insert to fail.';
    END IF;

    v_failed := false;
    BEGIN
        INSERT INTO public.activity_posters (
            activity_id, storage_key, original_name, mime_type, size_bytes, uploaded_by_user_id
        ) VALUES (v_activity_id, 'stage1/verify/completed.jpg', 'completed.jpg', 'image/jpeg', 64, v_user_id);
    EXCEPTION WHEN OTHERS THEN
        v_failed := true;
    END;
    IF NOT v_failed THEN
        RAISE EXCEPTION 'Expected a completed activity poster insert to fail.';
    END IF;
END;
$$;

DO $$
DECLARE
    v_user_id bigint;
    v_audit_id bigint;
    v_activity_id bigint;
    v_failed boolean;
BEGIN
    SELECT user_id INTO v_user_id FROM public.staff_users WHERE username = 'stage1_verify_audit';
    SELECT activity_id INTO v_activity_id FROM public.activities WHERE title = 'Stage 1 Draft Activity';

    INSERT INTO public.audit_logs (actor_user_id, actor_username, action, entity_type, entity_id)
    VALUES (v_user_id, 'stage1_verify_audit', 'verification', 'stage1', NULL)
    RETURNING audit_id INTO v_audit_id;

    v_failed := false;
    BEGIN
        UPDATE public.audit_logs SET action = 'tampered' WHERE audit_id = v_audit_id;
    EXCEPTION WHEN OTHERS THEN
        v_failed := true;
    END;
    IF NOT v_failed THEN
        RAISE EXCEPTION 'Expected audit log update to fail.';
    END IF;

    v_failed := false;
    BEGIN
        DELETE FROM public.audit_logs WHERE audit_id = v_audit_id;
    EXCEPTION WHEN OTHERS THEN
        v_failed := true;
    END;
    IF NOT v_failed THEN
        RAISE EXCEPTION 'Expected audit log delete to fail.';
    END IF;

    v_failed := false;
    BEGIN
        UPDATE public.activity_status_history SET note = 'tampered' WHERE activity_id = v_activity_id;
    EXCEPTION WHEN OTHERS THEN
        v_failed := true;
    END;
    IF NOT v_failed THEN
        RAISE EXCEPTION 'Expected status history update to fail.';
    END IF;

    v_failed := false;
    BEGIN
        UPDATE public.activities SET reference = 'ACT-2099-9999' WHERE activity_id = v_activity_id;
    EXCEPTION WHEN OTHERS THEN
        v_failed := true;
    END;
    IF NOT v_failed THEN
        RAISE EXCEPTION 'Expected activity reference update to fail.';
    END IF;
END;
$$;

DO $$
DECLARE
    v_failed boolean;
BEGIN
    v_failed := false;
    BEGIN
        INSERT INTO public.activity_reference_counters (reference_year, last_number) VALUES (2097, 1);
    EXCEPTION WHEN insufficient_privilege THEN
        v_failed := true;
    END;
    IF NOT v_failed THEN
        RAISE EXCEPTION 'Expected application counter insert to fail.';
    END IF;

    v_failed := false;
    BEGIN
        UPDATE public.staff_users SET role = 'coordinator' WHERE username = 'stage1_verify_admin';
    EXCEPTION WHEN insufficient_privilege THEN
        v_failed := true;
    END;
    IF NOT v_failed THEN
        RAISE EXCEPTION 'Expected application staff role update to fail.';
    END IF;

    v_failed := false;
    BEGIN
        DELETE FROM public.activities WHERE title = 'Stage 1 Draft Activity';
    EXCEPTION WHEN insufficient_privilege THEN
        v_failed := true;
    END;
    IF NOT v_failed THEN
        RAISE EXCEPTION 'Expected application activity delete to fail.';
    END IF;

    v_failed := false;
    BEGIN
        CREATE TABLE public.stage1_privilege_probe (id integer);
    EXCEPTION WHEN insufficient_privilege THEN
        v_failed := true;
    END;
    IF NOT v_failed THEN
        RAISE EXCEPTION 'Expected application schema create to fail.';
    END IF;

    v_failed := false;
    BEGIN
        PERFORM public.fn_next_activity_reference(2097);
    EXCEPTION WHEN insufficient_privilege THEN
        v_failed := true;
    END;
    IF NOT v_failed THEN
        RAISE EXCEPTION 'Expected application reference helper execute to fail.';
    END IF;
END;
$$;

DO $$
DECLARE
    v_activity_id bigint;
    v_failed boolean;
BEGIN
    SELECT activity_id INTO v_activity_id FROM public.activities WHERE title = 'Stage 1 Draft Activity';
    BEGIN
        DELETE FROM public.activity_sessions WHERE activity_id = v_activity_id;
        SET CONSTRAINTS ALL IMMEDIATE;
    EXCEPTION WHEN OTHERS THEN
        v_failed := true;
    END;
    IF NOT v_failed THEN
        RAISE EXCEPTION 'Expected deleting the only session to fail.';
    END IF;
END;
$$;

SET LOCAL ROLE tulonggis_owner;

DO $$
DECLARE
    v_failed boolean;
BEGIN
    v_failed := false;
    BEGIN
        DELETE FROM public.staff_users WHERE username = 'stage1_verify_audit';
    EXCEPTION WHEN foreign_key_violation OR restrict_violation THEN
        v_failed := true;
    END;
    IF NOT v_failed THEN
        RAISE EXCEPTION 'Expected the audit actor foreign key to restrict staff deletion.';
    END IF;
END;
$$;

UPDATE activity_categories SET is_active = false WHERE name = 'Environment';
SET LOCAL ROLE tulonggis_app;

DO $$
DECLARE
    v_user_id bigint;
    v_category_id bigint;
    v_office_id bigint;
    v_failed boolean;
BEGIN
    SELECT user_id INTO v_user_id FROM public.staff_users WHERE username = 'stage1_verify_admin';
    SELECT category_id INTO v_category_id FROM public.activity_categories WHERE name = 'Environment';
    SELECT office_id INTO v_office_id FROM public.organizing_offices WHERE name = 'Barangay Council';

    v_failed := false;
    BEGIN
        INSERT INTO public.activities (
            title, description, category_id, organizing_office_id, location,
            participation_type, attendee_capacity, status, created_by_user_id, updated_by_user_id
        ) VALUES (
            'Stage 1 Inactive Lookup', 'Inactive lookup verification', v_category_id, v_office_id,
            'Barangay Hall', 'attendees', 5, 'draft', v_user_id, v_user_id
        );
    EXCEPTION WHEN OTHERS THEN
        v_failed := true;
    END;
    IF NOT v_failed THEN
        RAISE EXCEPTION 'Expected an inactive category to be rejected.';
    END IF;
END;
$$;

ROLLBACK;
\echo 'Stage 1 verification passed; all test changes rolled back.'

