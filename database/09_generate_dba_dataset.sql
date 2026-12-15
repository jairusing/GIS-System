-- TulongGIS DBA Phase 2: Reproducible 1,000,000+ relational dataset generator.
-- Runs as superuser (SET ROLE tulonggis_owner) WITHOUT disabling triggers or constraints.
-- Uses batched commits + ANALYZE + DISCARD PLANS so trigger validation uses Index Only Scan
-- and reference counter updates do not accumulate a 1M-version single-transaction chain.
--
-- IMPORTANT: Run WITHOUT --single-transaction so each batch commits cleanly:
--   psql -h 127.0.0.1 -p 5432 -U postgres -d tulonggis -v ON_ERROR_STOP=1 -f database/09_generate_dba_dataset.sql

\set ON_ERROR_STOP on
SET ROLE tulonggis_owner;

-- Phase A: Residents (25,000), Activities (2,000), Sessions, Initial History, and first 5,000 Registrations
DO $$
DECLARE
    v_actor_id bigint;
    v_existing_synth bigint;
    v_res_base bigint;
    v_act_base bigint;
    v_cat_ids bigint[];
    v_off_ids bigint[];
BEGIN
    SELECT count(*) INTO v_existing_synth
    FROM public.activities
    WHERE creator_name = '[DBA-SYNTHETIC]';

    IF v_existing_synth > 0 THEN
        RAISE EXCEPTION 'Synthetic DBA dataset already exists (% activities). Run CALL public.sp_cleanup_dba_synthetic_dataset(); first.', v_existing_synth;
    END IF;

    SELECT user_id INTO v_actor_id
    FROM public.staff_users
    WHERE is_active = TRUE
    ORDER BY user_id
    LIMIT 1;

    IF v_actor_id IS NULL THEN
        RAISE EXCEPTION 'At least one active staff_users account is required.';
    END IF;

    SELECT array_agg(category_id ORDER BY category_id) INTO v_cat_ids
    FROM public.activity_categories
    WHERE is_active = TRUE;

    SELECT array_agg(office_id ORDER BY office_id) INTO v_off_ids
    FROM public.organizing_offices
    WHERE is_active = TRUE;

    WITH ins_res AS (
        INSERT INTO public.residents (
            full_name, contact_number, normalized_contact, purok_address, age, created_at, updated_at
        )
        SELECT
            format('DBA Resident %s', lpad(g::text, 5, '0')),
            format('0999%s', lpad(g::text, 7, '0')),
            format('0999%s', lpad(g::text, 7, '0')),
            format('[DBA-SYNTHETIC] Purok %s, Barangay Balele', ((g - 1) % 7) + 1),
            18 + ((g - 1) % 58),
            now() - (((g % 180) || ' days')::interval),
            now()
        FROM generate_series(1, 25000) AS g
        RETURNING resident_id
    )
    SELECT min(resident_id) - 1 INTO v_res_base FROM ins_res;

    WITH ins_act AS (
        INSERT INTO public.activities (
            title, description, category_id, organizing_office_id, location,
            participation_type, attendee_capacity, volunteer_capacity,
            registration_deadline, requires_identity_document, creator_name,
            poster_required, status, created_by_user_id, updated_by_user_id, created_at, updated_at
        )
        SELECT
            format('[DBA-SYNTHETIC] Community Activity %s', lpad(g::text, 4, '0')),
            format('Synthetic DBA scale-test activity #%s for Barangay Balele.', g),
            v_cat_ids[((g - 1) % array_length(v_cat_ids, 1)) + 1],
            v_off_ids[((g - 1) % array_length(v_off_ids, 1)) + 1],
            format('Purok %s Covered Court', ((g - 1) % 7) + 1),
            'both',
            400,
            200,
            now() + interval '180 days',
            (g % 5 = 0),
            '[DBA-SYNTHETIC]',
            FALSE,
            'published',
            v_actor_id,
            v_actor_id,
            now() - (((g % 90) || ' days')::interval),
            now()
        FROM generate_series(1, 2000) AS g
        RETURNING activity_id
    )
    SELECT min(activity_id) - 1 INTO v_act_base FROM ins_act;

    INSERT INTO public.activity_sessions (activity_id, starts_at, ends_at)
    SELECT
        v_act_base + g,
        date_trunc('day', now() + interval '30 days') + ((g % 60) * interval '1 day') + interval '8 hours',
        date_trunc('day', now() + interval '30 days') + ((g % 60) * interval '1 day') + interval '12 hours'
    FROM generate_series(1, 2000) AS g;

    INSERT INTO public.activity_status_history (activity_id, from_status, to_status, note, changed_by_user_id)
    SELECT
        v_act_base + g,
        NULL,
        'published',
        '[DBA-SYNTHETIC] Initial scale-test publish',
        v_actor_id
    FROM generate_series(1, 2000) AS g;

    -- Initial 5,000 registrations so ANALYZE gives the planner realistic table statistics
    INSERT INTO public.registrations (
        activity_id, resident_id, participation_role, status, is_walk_in,
        decision_note, decided_by_user_id, decided_at, encoded_by_user_id, created_at, updated_at
    )
    SELECT
        v_act_base + ((g - 1) / 500) + 1,
        v_res_base + (((((g - 1) / 500) * 13) + ((g - 1) % 500)) % 25000) + 1,
        CASE WHEN ((g - 1) % 500) < 300 THEN 'attendee' ELSE 'volunteer' END,
        CASE
            WHEN ((g - 1) % 500) < 200 THEN 'approved'
            WHEN ((g - 1) % 500) < 260 THEN 'pending'
            WHEN ((g - 1) % 500) < 285 THEN 'rejected'
            WHEN ((g - 1) % 500) < 300 THEN 'cancelled'
            WHEN ((g - 1) % 500) < 400 THEN 'approved'
            WHEN ((g - 1) % 500) < 450 THEN 'pending'
            WHEN ((g - 1) % 500) < 480 THEN 'rejected'
            ELSE 'cancelled'
        END,
        (((g - 1) % 10) = 0),
        '[DBA-SYNTHETIC] Scale-test record',
        CASE
            WHEN ((g - 1) % 500) < 200 OR ((g - 1) % 500) BETWEEN 260 AND 284
              OR ((g - 1) % 500) BETWEEN 300 AND 399 OR ((g - 1) % 500) BETWEEN 450 AND 479
            THEN v_actor_id ELSE NULL
        END,
        CASE
            WHEN ((g - 1) % 500) < 200 OR ((g - 1) % 500) BETWEEN 260 AND 284
              OR ((g - 1) % 500) BETWEEN 300 AND 399 OR ((g - 1) % 500) BETWEEN 450 AND 479
            THEN now() - (((g % 90) || ' days')::interval) ELSE NULL
        END,
        CASE WHEN (((g - 1) % 10) = 0) THEN v_actor_id ELSE NULL END,
        now() - (((g % 180) || ' days')::interval) - (((g % 86400) || ' seconds')::interval),
        now()
    FROM generate_series(1, 5000) AS g;
END;
$$;

-- Force planner to switch from Seq Scan to Index Scan for fn_validate_registration_write()
ANALYZE public.registrations;
DISCARD PLANS;

-- Phase B: Load remaining 995,000 registrations in 50,000-row committed batches
CREATE OR REPLACE PROCEDURE public.sp_load_dba_remaining_batches()
LANGUAGE plpgsql
AS $$
DECLARE
    v_actor_id bigint;
    v_res_base bigint;
    v_act_base bigint;
    v_start integer := 5001;
    v_end integer;
BEGIN
    SELECT user_id INTO v_actor_id
    FROM public.staff_users
    WHERE is_active = TRUE
    ORDER BY user_id
    LIMIT 1;

    SELECT min(resident_id) - 1 INTO v_res_base
    FROM public.residents
    WHERE purok_address LIKE '[DBA-SYNTHETIC] %';

    SELECT min(activity_id) - 1 INTO v_act_base
    FROM public.activities
    WHERE creator_name = '[DBA-SYNTHETIC]';

    WHILE v_start <= 1000000 LOOP
        v_end := LEAST(v_start + 49999, 1000000);

        INSERT INTO public.registrations (
            activity_id, resident_id, participation_role, status, is_walk_in,
            decision_note, decided_by_user_id, decided_at, encoded_by_user_id, created_at, updated_at
        )
        SELECT
            v_act_base + ((g - 1) / 500) + 1,
            v_res_base + (((((g - 1) / 500) * 13) + ((g - 1) % 500)) % 25000) + 1,
            CASE WHEN ((g - 1) % 500) < 300 THEN 'attendee' ELSE 'volunteer' END,
            CASE
                WHEN ((g - 1) % 500) < 200 THEN 'approved'
                WHEN ((g - 1) % 500) < 260 THEN 'pending'
                WHEN ((g - 1) % 500) < 285 THEN 'rejected'
                WHEN ((g - 1) % 500) < 300 THEN 'cancelled'
                WHEN ((g - 1) % 500) < 400 THEN 'approved'
                WHEN ((g - 1) % 500) < 450 THEN 'pending'
                WHEN ((g - 1) % 500) < 480 THEN 'rejected'
                ELSE 'cancelled'
            END,
            (((g - 1) % 10) = 0),
            '[DBA-SYNTHETIC] Scale-test record',
            CASE
                WHEN ((g - 1) % 500) < 200 OR ((g - 1) % 500) BETWEEN 260 AND 284
                  OR ((g - 1) % 500) BETWEEN 300 AND 399 OR ((g - 1) % 500) BETWEEN 450 AND 479
                THEN v_actor_id ELSE NULL
            END,
            CASE
                WHEN ((g - 1) % 500) < 200 OR ((g - 1) % 500) BETWEEN 260 AND 284
                  OR ((g - 1) % 500) BETWEEN 300 AND 399 OR ((g - 1) % 500) BETWEEN 450 AND 479
                THEN now() - (((g % 90) || ' days')::interval) ELSE NULL
            END,
            CASE WHEN (((g - 1) % 10) = 0) THEN v_actor_id ELSE NULL END,
            now() - (((g % 180) || ' days')::interval) - (((g % 86400) || ' seconds')::interval),
            now()
        FROM generate_series(v_start, v_end) AS g;

        COMMIT;
        v_start := v_end + 1;
    END LOOP;
END;
$$;

CALL public.sp_load_dba_remaining_batches();
DROP PROCEDURE public.sp_load_dba_remaining_batches();

-- Phase C: Transition synthetic activities from published -> completed so they do not flood
--          the public activities page, while preserving valid status history and registrations.
DO $$
DECLARE
    v_actor_id bigint;
BEGIN
    SELECT user_id INTO v_actor_id
    FROM public.staff_users
    WHERE is_active = TRUE
    ORDER BY user_id
    LIMIT 1;

    UPDATE public.activities
    SET status = 'completed',
        updated_by_user_id = v_actor_id
    WHERE creator_name = '[DBA-SYNTHETIC]'
      AND status = 'published';

    INSERT INTO public.activity_status_history (activity_id, from_status, to_status, note, changed_by_user_id)
    SELECT
        activity_id,
        'published',
        'completed',
        '[DBA-SYNTHETIC] Marked completed after registration load',
        v_actor_id
    FROM public.activities
    WHERE creator_name = '[DBA-SYNTHETIC]';
END;
$$;

-- Owner-only maintenance procedure to cleanly remove ONLY the synthetic DBA dataset.
CREATE OR REPLACE PROCEDURE public.sp_cleanup_dba_synthetic_dataset()
LANGUAGE plpgsql
SECURITY DEFINER
SET search_path = pg_catalog, public
AS $$
DECLARE
    v_act_ids bigint[];
BEGIN
    SELECT array_agg(activity_id) INTO v_act_ids
    FROM public.activities
    WHERE creator_name = '[DBA-SYNTHETIC]';

    IF v_act_ids IS NOT NULL THEN
        ALTER TABLE public.registration_status_history DISABLE TRIGGER trg_00_reg_status_history_append_only;
        ALTER TABLE public.activity_status_history DISABLE TRIGGER trg_00_activity_status_history_append_only;

        DELETE FROM public.attendance
        WHERE registration_id IN (
            SELECT registration_id FROM public.registrations WHERE activity_id = ANY(v_act_ids)
        );

        DELETE FROM public.registration_status_history
        WHERE registration_id IN (
            SELECT registration_id FROM public.registrations WHERE activity_id = ANY(v_act_ids)
        );

        DELETE FROM public.registrations WHERE activity_id = ANY(v_act_ids);
        DELETE FROM public.activity_status_history WHERE activity_id = ANY(v_act_ids);
        DELETE FROM public.activity_sessions WHERE activity_id = ANY(v_act_ids);
        DELETE FROM public.activities WHERE activity_id = ANY(v_act_ids);

        ALTER TABLE public.registration_status_history ENABLE TRIGGER trg_00_reg_status_history_append_only;
        ALTER TABLE public.activity_status_history ENABLE TRIGGER trg_00_activity_status_history_append_only;
    END IF;

    DELETE FROM public.residents
    WHERE purok_address LIKE '[DBA-SYNTHETIC] %';
END;
$$;

REVOKE ALL ON PROCEDURE public.sp_cleanup_dba_synthetic_dataset() FROM PUBLIC;

RESET ROLE;

ANALYZE public.residents;
ANALYZE public.activities;
ANALYZE public.activity_sessions;
ANALYZE public.activity_status_history;
ANALYZE public.registrations;
ANALYZE public.registration_status_history;
