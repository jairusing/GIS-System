-- TulongGIS — Fix OUT p_reference type mismatch on sp_submit_resident_registration
-- Aligns OUT p_reference to text to match sp_submit_registration(OUT p_reference text).

SET search_path = public;

DROP PROCEDURE IF EXISTS public.sp_submit_resident_registration(
    bigint,
    text,
    text,
    text,
    integer,
    text,
    bigint
);

CREATE PROCEDURE public.sp_submit_resident_registration(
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

ALTER PROCEDURE public.sp_submit_resident_registration(bigint, text, text, text, integer, text, bigint) OWNER TO tulonggis_owner;
REVOKE ALL ON PROCEDURE public.sp_submit_resident_registration(bigint, text, text, text, integer, text, bigint) FROM PUBLIC;
GRANT EXECUTE ON PROCEDURE public.sp_submit_resident_registration(bigint, text, text, text, integer, text, bigint) TO tulonggis_app;
