-- TulongGIS Migration 21: Duplicate Account Registration Prevention & Resident Verification
-- Additive migration. Preserves all existing registrations and resident records.
-- Run with: psql -h 127.0.0.1 -p 5432 -U postgres -d tulonggis --single-transaction -v ON_ERROR_STOP=1 -f database/21_duplicate_and_verification.sql

SET lock_timeout = '5s';
SET statement_timeout = '30s';

-- 1. Prevent duplicate active registrations per authenticated resident account and activity
CREATE UNIQUE INDEX IF NOT EXISTS uq_registrations_active_account_activity
    ON public.registrations (activity_id, resident_account_id)
    WHERE resident_account_id IS NOT NULL
      AND status IN ('pending', 'approved');

-- 2. Add resident verification status fields to public.resident_accounts
ALTER TABLE public.resident_accounts
    ADD COLUMN IF NOT EXISTS verification_status varchar(20) NOT NULL DEFAULT 'pending',
    ADD COLUMN IF NOT EXISTS verified_by_user_id bigint NULL REFERENCES public.staff_users(user_id) ON DELETE RESTRICT,
    ADD COLUMN IF NOT EXISTS verified_at timestamptz NULL,
    ADD COLUMN IF NOT EXISTS verification_note varchar(500) NULL;

DO $$
BEGIN
    IF NOT EXISTS (
        SELECT 1 FROM pg_constraint
        WHERE conrelid = 'public.resident_accounts'::regclass
          AND conname = 'chk_resident_accounts_verification_status'
    ) THEN
        ALTER TABLE public.resident_accounts
            ADD CONSTRAINT chk_resident_accounts_verification_status
            CHECK (verification_status IN ('pending', 'verified', 'rejected', 'suspended'));
    END IF;
END;
$$;

CREATE INDEX IF NOT EXISTS idx_resident_accounts_verification_status
    ON public.resident_accounts (verification_status, created_at DESC);

-- Explicit existing-account policy:
-- - Existing demo accounts (is_demo = true) retain verified status for demonstration.
-- - Existing non-demo accounts (is_demo = false) remain pending for manual staff verification.
UPDATE public.resident_accounts
SET verification_status = 'verified',
    verified_at = now(),
    verification_note = 'Existing demo resident account retained as verified for demonstration.',
    updated_at = now()
WHERE is_demo = true
  AND verification_status = 'pending';

-- 3. Update sp_submit_resident_registration to enforce verified status and atomic account uniqueness
CREATE OR REPLACE PROCEDURE public.sp_submit_resident_registration(
    IN p_activity_id bigint,
    IN p_full_name text,
    IN p_contact_number text,
    IN p_purok_address text,
    IN p_age integer,
    IN p_participation_role text,
    IN p_resident_account_id bigint,
    OUT p_registration_id bigint,
    OUT p_reference text
)
LANGUAGE plpgsql
SECURITY DEFINER
SET search_path = pg_catalog, public
AS $$
DECLARE
    v_active boolean;
    v_verification_status text;
BEGIN
    SELECT is_active, verification_status
    INTO v_active, v_verification_status
    FROM public.resident_accounts
    WHERE resident_account_id = p_resident_account_id;

    IF v_active IS DISTINCT FROM true THEN
        RAISE EXCEPTION 'Authenticated active resident account is required.';
    END IF;

    IF v_verification_status IS DISTINCT FROM 'verified' THEN
        RAISE EXCEPTION 'Your resident account must be verified by barangay staff before submitting resident registrations.';
    END IF;

    CALL public.sp_submit_registration(
        p_activity_id,
        p_full_name,
        p_contact_number,
        p_purok_address,
        p_age,
        p_participation_role,
        false,
        NULL,
        NULL,
        p_registration_id,
        p_reference
    );

    BEGIN
        UPDATE public.registrations
        SET resident_account_id = p_resident_account_id
        WHERE registration_id = p_registration_id;
    EXCEPTION WHEN unique_violation THEN
        RAISE EXCEPTION 'You already have an active registration for this activity.' USING ERRCODE = '23505';
    END;
END;
$$;

ALTER PROCEDURE public.sp_submit_resident_registration(bigint, text, text, text, integer, text, bigint) OWNER TO tulonggis_owner;
REVOKE ALL ON PROCEDURE public.sp_submit_resident_registration(bigint, text, text, text, integer, text, bigint) FROM PUBLIC;
GRANT EXECUTE ON PROCEDURE public.sp_submit_resident_registration(bigint, text, text, text, integer, text, bigint) TO tulonggis_app;

-- 4. Staff procedure to verify, reject, or suspend a resident account
CREATE OR REPLACE PROCEDURE public.sp_verify_resident_account(
    IN p_resident_account_id bigint,
    IN p_verification_status text,
    IN p_verification_note text,
    IN p_actor_user_id bigint,
    IN p_actor_username text
)
LANGUAGE plpgsql
SECURITY DEFINER
SET search_path = pg_catalog, public
AS $$
DECLARE
    v_status text := lower(btrim(COALESCE(p_verification_status, '')));
    v_note text := NULLIF(btrim(COALESCE(p_verification_note, '')), '');
    v_actor_username text;
    v_username text;
    v_prev_status text;
BEGIN
    IF p_actor_user_id IS NULL OR p_actor_user_id <= 0 OR btrim(COALESCE(p_actor_username, '')) = '' THEN
        RAISE EXCEPTION 'Authorized staff actor is required.';
    END IF;

    SELECT username INTO v_actor_username
    FROM public.staff_users
    WHERE user_id = p_actor_user_id
      AND is_active = true
      AND role IN ('administrator', 'coordinator');

    IF v_actor_username IS NULL OR lower(btrim(v_actor_username)) <> lower(btrim(p_actor_username)) THEN
        RAISE EXCEPTION 'Authorized active staff actor is required.';
    END IF;

    IF v_status NOT IN ('verified', 'rejected', 'suspended') THEN
        RAISE EXCEPTION 'Select a valid verification status (verified, rejected, or suspended).';
    END IF;

    IF v_note IS NOT NULL AND length(v_note) > 500 THEN
        RAISE EXCEPTION 'Verification note must be 500 characters or fewer.';
    END IF;

    SELECT username, verification_status
    INTO v_username, v_prev_status
    FROM public.resident_accounts
    WHERE resident_account_id = p_resident_account_id
    FOR UPDATE;

    IF NOT FOUND THEN
        RAISE EXCEPTION 'Resident account not found.';
    END IF;

    UPDATE public.resident_accounts
    SET verification_status = v_status,
        verified_by_user_id = p_actor_user_id,
        verified_at = now(),
        verification_note = v_note,
        updated_at = now()
    WHERE resident_account_id = p_resident_account_id;

    INSERT INTO public.audit_logs (
        actor_user_id, actor_username, action, entity_type, entity_id, details
    ) VALUES (
        p_actor_user_id,
        v_actor_username,
        'resident_account.verification_updated',
        'resident_account',
        p_resident_account_id,
        jsonb_build_object(
            'username', v_username,
            'from_status', v_prev_status,
            'to_status', v_status,
            'note', v_note
        )
    );
END;
$$;

ALTER PROCEDURE public.sp_verify_resident_account(bigint, text, text, bigint, text) OWNER TO tulonggis_owner;
REVOKE ALL ON PROCEDURE public.sp_verify_resident_account(bigint, text, text, bigint, text) FROM PUBLIC;
GRANT EXECUTE ON PROCEDURE public.sp_verify_resident_account(bigint, text, text, bigint, text) TO tulonggis_app;
