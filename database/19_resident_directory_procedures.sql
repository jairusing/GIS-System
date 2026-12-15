-- TulongGIS — Resident Directory Stored Functions & Update Procedure
-- Excludes synthetic DBA residents ('DBA Resident %') from operational directory views.

SET search_path = public;

CREATE OR REPLACE FUNCTION public.fn_count_operational_residents(
    p_search text DEFAULT NULL
)
RETURNS bigint
LANGUAGE sql
STABLE
AS $function$
    SELECT count(*)
    FROM public.residents r
    WHERE r.full_name NOT LIKE 'DBA Resident %'
      AND (
          NULLIF(btrim(COALESCE(p_search, '')), '') IS NULL
          OR r.full_name ILIKE '%' || btrim(p_search) || '%'
          OR r.contact_number ILIKE '%' || btrim(p_search) || '%'
      );
$function$;

CREATE OR REPLACE FUNCTION public.fn_list_operational_residents(
    p_search text DEFAULT NULL,
    p_limit integer DEFAULT 25,
    p_offset integer DEFAULT 0
)
RETURNS TABLE(
    resident_id bigint,
    full_name character varying,
    contact_number character varying,
    purok_address character varying,
    registration_count bigint,
    last_participated_at timestamp with time zone,
    created_at timestamp with time zone
)
LANGUAGE sql
STABLE
AS $function$
    SELECT
        r.resident_id,
        r.full_name,
        r.contact_number,
        r.purok_address,
        count(reg.registration_id) FILTER (WHERE a.title NOT LIKE '[DBA-SYNTHETIC]%') AS registration_count,
        max(reg.created_at) FILTER (WHERE a.title NOT LIKE '[DBA-SYNTHETIC]%') AS last_participated_at,
        r.created_at
    FROM public.residents r
    LEFT JOIN public.registrations reg ON reg.resident_id = r.resident_id
    LEFT JOIN public.activities a ON a.activity_id = reg.activity_id
    WHERE r.full_name NOT LIKE 'DBA Resident %'
      AND (
          NULLIF(btrim(COALESCE(p_search, '')), '') IS NULL
          OR r.full_name ILIKE '%' || btrim(p_search) || '%'
          OR r.contact_number ILIKE '%' || btrim(p_search) || '%'
      )
    GROUP BY r.resident_id
    ORDER BY COALESCE(max(reg.created_at) FILTER (WHERE a.title NOT LIKE '[DBA-SYNTHETIC]%'), r.created_at) DESC, r.resident_id DESC
    LIMIT GREATEST(1, LEAST(COALESCE(p_limit, 25), 100))
    OFFSET GREATEST(0, COALESCE(p_offset, 0));
$function$;

-- Note on trust boundary: tulonggis_app is a shared application role; PostgreSQL validates
-- p_actor_user_id/p_actor_username against active staff_users, while PHP session auth identifies the human caller.
CREATE OR REPLACE PROCEDURE public.sp_update_resident(
    IN p_resident_id bigint,
    IN p_full_name text,
    IN p_contact_number text,
    IN p_purok_address text,
    IN p_actor_user_id bigint,
    IN p_actor_username text
)
LANGUAGE plpgsql
SECURITY DEFINER
SET search_path = pg_catalog, public
AS $procedure$
DECLARE
    v_full_name text := btrim(COALESCE(p_full_name, ''));
    v_contact text := btrim(COALESCE(p_contact_number, ''));
    v_norm_contact text := regexp_replace(v_contact, '[^0-9]', '', 'g');
    v_purok text := NULLIF(btrim(COALESCE(p_purok_address, '')), '');
    v_existing_name text;
    v_actor_username text;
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

    IF v_full_name = '' OR length(v_full_name) > 120 THEN
        RAISE EXCEPTION 'Full name is required and must be 120 characters or fewer.';
    END IF;

    IF v_contact = '' OR length(v_norm_contact) < 7 OR length(v_contact) > 30 THEN
        RAISE EXCEPTION 'Enter a valid contact number (at least 7 digits).';
    END IF;

    IF v_purok IS NOT NULL AND length(v_purok) > 160 THEN
        RAISE EXCEPTION 'Purok or address must be 160 characters or fewer.';
    END IF;

    SELECT full_name INTO v_existing_name
    FROM public.residents
    WHERE resident_id = p_resident_id
      AND full_name NOT LIKE 'DBA Resident %';

    IF v_existing_name IS NULL THEN
        RAISE EXCEPTION 'Resident record not found.';
    END IF;

    UPDATE public.residents
    SET full_name = v_full_name,
        contact_number = v_contact,
        normalized_contact = v_norm_contact,
        purok_address = v_purok,
        updated_at = now()
    WHERE resident_id = p_resident_id;

    INSERT INTO public.audit_logs (
        actor_user_id, actor_username, action, entity_type, entity_id, details
    ) VALUES (
        p_actor_user_id,
        v_actor_username,
        'resident.updated',
        'resident',
        p_resident_id,
        jsonb_build_object('previous_name', v_existing_name, 'updated_name', v_full_name)
    );
END;
$procedure$;

ALTER FUNCTION public.fn_count_operational_residents(text) OWNER TO tulonggis_owner;
ALTER FUNCTION public.fn_list_operational_residents(text, integer, integer) OWNER TO tulonggis_owner;
ALTER PROCEDURE public.sp_update_resident(bigint, text, text, text, bigint, text) OWNER TO tulonggis_owner;

REVOKE ALL ON FUNCTION public.fn_count_operational_residents(text) FROM PUBLIC;
REVOKE ALL ON FUNCTION public.fn_list_operational_residents(text, integer, integer) FROM PUBLIC;
REVOKE ALL ON PROCEDURE public.sp_update_resident(bigint, text, text, text, bigint, text) FROM PUBLIC;

GRANT EXECUTE ON FUNCTION public.fn_count_operational_residents(text) TO tulonggis_app;
GRANT EXECUTE ON FUNCTION public.fn_list_operational_residents(text, integer, integer) TO tulonggis_app;
GRANT EXECUTE ON PROCEDURE public.sp_update_resident(bigint, text, text, text, bigint, text) TO tulonggis_app;
