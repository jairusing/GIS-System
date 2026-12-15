-- TulongGIS Migration 20: Privacy Notice & Consent Records
-- Additive migration. Preserves all existing resident_accounts and registrations.
-- Run with: psql -U postgres -d tulonggis --single-transaction -v ON_ERROR_STOP=1 -f database/20_privacy_consent_records.sql

SET lock_timeout = '5s';
SET statement_timeout = '30s';

CREATE TABLE IF NOT EXISTS public.privacy_consents (
    consent_id              bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    resident_account_id     bigint NULL REFERENCES public.resident_accounts(resident_account_id) ON DELETE RESTRICT,
    registration_id         bigint NULL REFERENCES public.registrations(registration_id) ON DELETE RESTRICT,
    consent_context         varchar(40) NOT NULL CHECK (consent_context IN ('resident_signup', 'guest_registration', 'resident_registration')),
    notice_version          varchar(20) NOT NULL CHECK (notice_version IN ('1.0')),
    consented_at            timestamptz NOT NULL DEFAULT now(),
    CONSTRAINT chk_privacy_consents_target CHECK (resident_account_id IS NOT NULL OR registration_id IS NOT NULL)
);

ALTER TABLE public.privacy_consents OWNER TO tulonggis_owner;

CREATE INDEX IF NOT EXISTS idx_privacy_consents_account_time
    ON public.privacy_consents (resident_account_id, consented_at DESC)
    WHERE resident_account_id IS NOT NULL;

CREATE INDEX IF NOT EXISTS idx_privacy_consents_registration_time
    ON public.privacy_consents (registration_id, consented_at DESC)
    WHERE registration_id IS NOT NULL;

REVOKE ALL ON TABLE public.privacy_consents FROM PUBLIC;
REVOKE ALL ON TABLE public.privacy_consents FROM tulonggis_app;

CREATE OR REPLACE PROCEDURE public.sp_record_privacy_consent(
    IN p_consent_context text,
    IN p_notice_version text,
    IN p_resident_account_id bigint DEFAULT NULL,
    IN p_registration_id bigint DEFAULT NULL
)
LANGUAGE plpgsql
SECURITY DEFINER
SET search_path = pg_catalog, public
AS $$
DECLARE
    v_context text := lower(btrim(COALESCE(p_consent_context, '')));
    v_version text := btrim(COALESCE(p_notice_version, ''));
    v_reg_account_id bigint;
    v_reg_walk_in boolean;
BEGIN
    IF v_context NOT IN ('resident_signup', 'guest_registration', 'resident_registration') THEN
        RAISE EXCEPTION 'Invalid consent context.';
    END IF;

    IF v_version <> '1.0' THEN
        RAISE EXCEPTION 'Unsupported privacy notice version.';
    END IF;

    IF v_context = 'resident_signup' THEN
        IF p_resident_account_id IS NULL OR p_resident_account_id <= 0 OR p_registration_id IS NOT NULL THEN
            RAISE EXCEPTION 'Resident signup consent requires a valid resident account.';
        END IF;

        IF NOT EXISTS (
            SELECT 1
            FROM public.resident_accounts ra
            WHERE ra.resident_account_id = p_resident_account_id
              AND ra.is_active = true
        ) THEN
            RAISE EXCEPTION 'Resident account not found for consent recording.';
        END IF;

        INSERT INTO public.privacy_consents (
            resident_account_id,
            registration_id,
            consent_context,
            notice_version,
            consented_at
        ) VALUES (
            p_resident_account_id,
            NULL,
            v_context,
            v_version,
            now()
        );
        RETURN;
    END IF;

    IF p_registration_id IS NULL OR p_registration_id <= 0 THEN
        RAISE EXCEPTION 'Registration consent requires a valid registration.';
    END IF;

    SELECT r.resident_account_id, r.is_walk_in
    INTO v_reg_account_id, v_reg_walk_in
    FROM public.registrations r
    WHERE r.registration_id = p_registration_id;

    IF NOT FOUND THEN
        RAISE EXCEPTION 'Registration not found for consent recording.';
    END IF;

    IF v_reg_walk_in THEN
        RAISE EXCEPTION 'Walk-in registrations do not record self-service resident consent.';
    END IF;

    IF v_context = 'guest_registration' THEN
        IF p_resident_account_id IS NOT NULL OR v_reg_account_id IS NOT NULL THEN
            RAISE EXCEPTION 'Guest registration consent cannot reference a resident account.';
        END IF;
    ELSE
        IF p_resident_account_id IS NULL OR p_resident_account_id <= 0 OR v_reg_account_id IS DISTINCT FROM p_resident_account_id THEN
            RAISE EXCEPTION 'Resident registration consent does not match registration ownership.';
        END IF;

        IF NOT EXISTS (
            SELECT 1
            FROM public.resident_accounts ra
            WHERE ra.resident_account_id = p_resident_account_id
              AND ra.is_active = true
        ) THEN
            RAISE EXCEPTION 'Resident account not found for consent recording.';
        END IF;
    END IF;

    INSERT INTO public.privacy_consents (
        resident_account_id,
        registration_id,
        consent_context,
        notice_version,
        consented_at
    ) VALUES (
        CASE WHEN v_context = 'resident_registration' THEN p_resident_account_id ELSE NULL END,
        p_registration_id,
        v_context,
        v_version,
        now()
    );
END;
$$;

ALTER PROCEDURE public.sp_record_privacy_consent(text, text, bigint, bigint) OWNER TO tulonggis_owner;
REVOKE ALL ON PROCEDURE public.sp_record_privacy_consent(text, text, bigint, bigint) FROM PUBLIC;
GRANT EXECUTE ON PROCEDURE public.sp_record_privacy_consent(text, text, bigint, bigint) TO tulonggis_app;
