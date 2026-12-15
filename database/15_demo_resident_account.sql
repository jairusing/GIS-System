-- TulongGIS — Additive Demo Resident Account Schema & Routines
-- Strictly isolated from staff_users; preserves all 1,000,004 existing registrations unlinked.

SET search_path = public;

CREATE TABLE IF NOT EXISTS public.resident_accounts (
    resident_account_id bigserial PRIMARY KEY,
    username varchar(60) NOT NULL UNIQUE,
    full_name varchar(120) NOT NULL,
    password_hash text NOT NULL,
    is_active boolean NOT NULL DEFAULT true,
    is_demo boolean NOT NULL DEFAULT true,
    last_login_at timestamp with time zone NULL,
    created_at timestamp with time zone NOT NULL DEFAULT now(),
    updated_at timestamp with time zone NOT NULL DEFAULT now(),
    CONSTRAINT chk_resident_accounts_username_nonblank CHECK (btrim(username) <> ''),
    CONSTRAINT chk_resident_accounts_full_name_nonblank CHECK (btrim(full_name) <> ''),
    CONSTRAINT chk_resident_accounts_password_nonblank CHECK (btrim(password_hash) <> '')
);

ALTER TABLE public.resident_accounts OWNER TO tulonggis_owner;
REVOKE ALL ON public.resident_accounts FROM PUBLIC;
REVOKE ALL ON SEQUENCE public.resident_accounts_resident_account_id_seq FROM PUBLIC;
GRANT SELECT ON public.resident_accounts TO tulonggis_app;

ALTER TABLE public.registrations
    ADD COLUMN IF NOT EXISTS resident_account_id bigint NULL
    REFERENCES public.resident_accounts(resident_account_id);

CREATE INDEX IF NOT EXISTS idx_registrations_resident_account
    ON public.registrations (resident_account_id, created_at DESC)
    WHERE resident_account_id IS NOT NULL;

CREATE OR REPLACE PROCEDURE public.sp_create_demo_resident_account(
    IN p_username text,
    IN p_full_name text,
    IN p_password_hash text
)
LANGUAGE plpgsql
SECURITY DEFINER
SET search_path = pg_catalog, public
AS $procedure$
DECLARE
    v_username text := lower(btrim(COALESCE(p_username, '')));
    v_full_name text := btrim(COALESCE(p_full_name, ''));
BEGIN
    IF v_username = '' OR v_full_name = '' OR btrim(COALESCE(p_password_hash, '')) = '' THEN
        RAISE EXCEPTION 'Username, full name, and password hash are required.';
    END IF;

    IF EXISTS (
        SELECT 1
        FROM public.resident_accounts
        WHERE lower(username) = v_username
    ) THEN
        RAISE EXCEPTION 'Resident username "%" already exists.', v_username;
    END IF;

    INSERT INTO public.resident_accounts (username, full_name, password_hash, is_active, is_demo)
    VALUES (v_username, v_full_name, p_password_hash, true, true);
END;
$procedure$;

CREATE OR REPLACE PROCEDURE public.sp_record_resident_login(
    IN p_resident_account_id bigint
)
LANGUAGE plpgsql
SECURITY DEFINER
SET search_path = pg_catalog, public
AS $procedure$
DECLARE
    v_username text;
BEGIN
    SELECT username INTO v_username
    FROM public.resident_accounts
    WHERE resident_account_id = p_resident_account_id
      AND is_active = true;

    IF v_username IS NULL THEN
        RAISE EXCEPTION 'Active resident account not found.';
    END IF;

    UPDATE public.resident_accounts
    SET last_login_at = now(),
        updated_at = now()
    WHERE resident_account_id = p_resident_account_id;

    INSERT INTO public.audit_logs (
        actor_user_id, actor_username, action, entity_type, entity_id, details
    ) VALUES (
        NULL,
        v_username,
        'resident.login.success',
        'resident_accounts',
        p_resident_account_id,
        jsonb_build_object('demo', true)
    );
END;
$procedure$;

CREATE OR REPLACE PROCEDURE public.sp_submit_resident_registration(
    IN p_activity_id bigint,
    IN p_full_name text,
    IN p_contact_number text,
    IN p_purok_address text,
    IN p_age integer,
    IN p_participation_role text,
    IN p_resident_account_id bigint,
    OUT p_registration_id bigint,
    OUT p_reference character varying
)
LANGUAGE plpgsql
SECURITY DEFINER
SET search_path = pg_catalog, public
AS $procedure$
DECLARE
    v_active boolean;
BEGIN
    SELECT is_active INTO v_active
    FROM public.resident_accounts
    WHERE resident_account_id = p_resident_account_id;

    IF v_active IS DISTINCT FROM true THEN
        RAISE EXCEPTION 'Authenticated active resident account is required.';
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

    UPDATE public.registrations
    SET resident_account_id = p_resident_account_id
    WHERE registration_id = p_registration_id;
END;
$procedure$;

CREATE OR REPLACE FUNCTION public.fn_list_resident_account_registrations(
    p_resident_account_id bigint
)
RETURNS TABLE(
    registration_id bigint,
    reference character varying,
    activity_id bigint,
    activity_reference character varying,
    activity_title character varying,
    activity_location character varying,
    participation_role character varying,
    status character varying,
    decision_note text,
    first_starts_at timestamp with time zone,
    created_at timestamp with time zone,
    decided_at timestamp with time zone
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
        a.location AS activity_location,
        r.participation_role,
        r.status,
        r.decision_note,
        (
            SELECT min(s.starts_at)
            FROM public.activity_sessions s
            WHERE s.activity_id = a.activity_id
        ) AS first_starts_at,
        r.created_at,
        r.decided_at
    FROM public.registrations r
    JOIN public.activities a ON a.activity_id = r.activity_id
    WHERE p_resident_account_id IS NOT NULL
      AND p_resident_account_id > 0
      AND r.resident_account_id = p_resident_account_id
    ORDER BY r.created_at DESC, r.registration_id DESC;
$function$;

ALTER PROCEDURE public.sp_create_demo_resident_account(text, text, text) OWNER TO tulonggis_owner;
ALTER PROCEDURE public.sp_record_resident_login(bigint) OWNER TO tulonggis_owner;
ALTER PROCEDURE public.sp_submit_resident_registration(bigint, text, text, text, integer, text, bigint) OWNER TO tulonggis_owner;
ALTER FUNCTION public.fn_list_resident_account_registrations(bigint) OWNER TO tulonggis_owner;

REVOKE ALL ON PROCEDURE public.sp_create_demo_resident_account(text, text, text) FROM PUBLIC;
REVOKE ALL ON PROCEDURE public.sp_record_resident_login(bigint) FROM PUBLIC;
REVOKE ALL ON PROCEDURE public.sp_submit_resident_registration(bigint, text, text, text, integer, text, bigint) FROM PUBLIC;
REVOKE ALL ON FUNCTION public.fn_list_resident_account_registrations(bigint) FROM PUBLIC;

GRANT EXECUTE ON PROCEDURE public.sp_create_demo_resident_account(text, text, text) TO tulonggis_app;
GRANT EXECUTE ON PROCEDURE public.sp_record_resident_login(bigint) TO tulonggis_app;
GRANT EXECUTE ON PROCEDURE public.sp_submit_resident_registration(bigint, text, text, text, integer, text, bigint) TO tulonggis_app;
GRANT EXECUTE ON FUNCTION public.fn_list_resident_account_registrations(bigint) TO tulonggis_app;
