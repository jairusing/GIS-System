-- TulongGIS — Public Resident Sign-Up Migration
-- Forward-only additive migration preserving userpogi, all staff accounts, and 1M+ registrations.

SET search_path = public;

ALTER TABLE public.resident_accounts
    ADD COLUMN IF NOT EXISTS contact_number varchar(30) NULL,
    ADD COLUMN IF NOT EXISTS normalized_contact varchar(30) NULL;

CREATE UNIQUE INDEX IF NOT EXISTS uq_resident_accounts_username_lower
    ON public.resident_accounts (lower(username));

CREATE UNIQUE INDEX IF NOT EXISTS uq_resident_accounts_normalized_contact
    ON public.resident_accounts (normalized_contact)
    WHERE normalized_contact IS NOT NULL;

CREATE OR REPLACE PROCEDURE public.sp_register_resident_account(
    IN p_full_name text,
    IN p_contact_number text,
    IN p_username text,
    IN p_password_hash text,
    OUT p_resident_account_id bigint,
    OUT p_username_out text
)
LANGUAGE plpgsql
SECURITY DEFINER
SET search_path = pg_catalog, public
AS $procedure$
DECLARE
    v_full_name text := btrim(COALESCE(p_full_name, ''));
    v_contact text := btrim(COALESCE(p_contact_number, ''));
    v_norm_contact text := regexp_replace(v_contact, '[^0-9]', '', 'g');
    v_username text := lower(btrim(COALESCE(p_username, '')));
BEGIN
    IF v_full_name = '' OR v_contact = '' OR v_username = '' OR btrim(COALESCE(p_password_hash, '')) = '' THEN
        RAISE EXCEPTION 'Full name, contact number, username, and password are required.';
    END IF;

    IF length(v_norm_contact) < 7 THEN
        RAISE EXCEPTION 'Enter a valid contact number with at least 7 digits.';
    END IF;

    IF v_username !~ '^[a-z0-9._-]{3,40}$' THEN
        RAISE EXCEPTION 'Username must be 3 to 40 characters using letters, numbers, dots, underscores, or hyphens.';
    END IF;

    IF v_username IN ('admin', 'administrator', 'coordinator', 'staff', 'system', 'root') THEN
        RAISE EXCEPTION 'That username is reserved.';
    END IF;

    IF EXISTS (
        SELECT 1
        FROM public.resident_accounts
        WHERE lower(username) = v_username
    ) THEN
        RAISE EXCEPTION 'That username is already taken.';
    END IF;

    IF EXISTS (
        SELECT 1
        FROM public.resident_accounts
        WHERE normalized_contact = v_norm_contact
    ) THEN
        RAISE EXCEPTION 'An account with that contact number already exists.';
    END IF;

    INSERT INTO public.resident_accounts (
        username,
        full_name,
        contact_number,
        normalized_contact,
        password_hash,
        is_active,
        is_demo,
        last_login_at
    ) VALUES (
        v_username,
        v_full_name,
        v_contact,
        v_norm_contact,
        p_password_hash,
        true,
        false,
        now()
    )
    RETURNING resident_account_id, username
    INTO p_resident_account_id, p_username_out;

    INSERT INTO public.audit_logs (
        actor_user_id, actor_username, action, entity_type, entity_id, details
    ) VALUES (
        NULL,
        p_username_out,
        'resident.signup',
        'resident_accounts',
        p_resident_account_id,
        jsonb_build_object('is_demo', false)
    );
END;
$procedure$;

ALTER PROCEDURE public.sp_register_resident_account(text, text, text, text) OWNER TO tulonggis_owner;
REVOKE ALL ON PROCEDURE public.sp_register_resident_account(text, text, text, text) FROM PUBLIC;
GRANT EXECUTE ON PROCEDURE public.sp_register_resident_account(text, text, text, text) TO tulonggis_app;
