-- TulongGIS Stage 1: functions and triggers.
-- Run connected to the tulonggis database as a superuser:
--   psql -U postgres -d tulonggis -f database/03_functions_and_triggers.sql

\set ON_ERROR_STOP on
SET ROLE tulonggis_owner;

CREATE OR REPLACE FUNCTION public.fn_set_updated_at()
RETURNS trigger
LANGUAGE plpgsql
AS $$
BEGIN
    NEW.updated_at := now();
    RETURN NEW;
END;
$$;

CREATE OR REPLACE FUNCTION public.fn_next_activity_reference(p_year integer)
RETURNS text
LANGUAGE plpgsql
SECURITY DEFINER
SET search_path = pg_catalog
AS $$
DECLARE
    v_last integer;
BEGIN
    IF p_year IS NULL OR p_year < 2000 OR p_year > 9999 THEN
        RAISE EXCEPTION 'Reference year must be between 2000 and 9999.';
    END IF;

    INSERT INTO public.activity_reference_counters AS c (reference_year, last_number, updated_at)
    VALUES (p_year, 1, now())
    ON CONFLICT (reference_year) DO UPDATE
        SET last_number = c.last_number + 1,
            updated_at = now()
    RETURNING last_number INTO v_last;

    RETURN format('ACT-%s-%s', p_year, lpad(v_last::text, 4, '0'));
END;
$$;

CREATE OR REPLACE FUNCTION public.fn_assign_activity_reference()
RETURNS trigger
LANGUAGE plpgsql
SECURITY DEFINER
SET search_path = pg_catalog
AS $$
DECLARE
    v_year integer;
BEGIN
    v_year := EXTRACT(YEAR FROM (now() AT TIME ZONE 'Asia/Manila'))::integer;
    NEW.reference := public.fn_next_activity_reference(v_year);
    RETURN NEW;
END;
$$;

CREATE OR REPLACE FUNCTION public.fn_guard_activity_reference_immutable()
RETURNS trigger
LANGUAGE plpgsql
AS $$
BEGIN
    IF NEW.reference IS DISTINCT FROM OLD.reference THEN
        RAISE EXCEPTION 'Activity reference is immutable.';
    END IF;
    RETURN NEW;
END;
$$;

CREATE OR REPLACE FUNCTION public.fn_block_terminal_activity_update()
RETURNS trigger
LANGUAGE plpgsql
AS $$
BEGIN
    IF OLD.status IN ('cancelled', 'completed') THEN
        RAISE EXCEPTION 'Activity % is % and cannot be changed.', OLD.activity_id, OLD.status;
    END IF;
    RETURN NEW;
END;
$$;

CREATE OR REPLACE FUNCTION public.fn_validate_activity_status_transition()
RETURNS trigger
LANGUAGE plpgsql
AS $$
BEGIN
    IF NEW.status = OLD.status THEN
        RETURN NEW;
    END IF;

    IF NOT (
        (OLD.status = 'draft' AND NEW.status IN ('published', 'cancelled'))
        OR (OLD.status = 'published' AND NEW.status IN ('postponed', 'cancelled', 'completed'))
        OR (OLD.status = 'postponed' AND NEW.status IN ('published', 'cancelled', 'completed'))
    ) THEN
        RAISE EXCEPTION 'Invalid activity status transition from % to %.', OLD.status, NEW.status;
    END IF;

    RETURN NEW;
END;
$$;

CREATE OR REPLACE FUNCTION public.fn_validate_activity_lookups()
RETURNS trigger
LANGUAGE plpgsql
AS $$
BEGIN
    IF TG_OP = 'INSERT' THEN
        IF NOT EXISTS (
            SELECT 1 FROM public.activity_categories
            WHERE category_id = NEW.category_id AND is_active
        ) THEN
            RAISE EXCEPTION 'The selected activity category is not active.';
        END IF;

        IF NOT EXISTS (
            SELECT 1 FROM public.organizing_offices
            WHERE office_id = NEW.organizing_office_id AND is_active
        ) THEN
            RAISE EXCEPTION 'The selected organizing office is not active.';
        END IF;
    ELSE
        IF NEW.category_id IS DISTINCT FROM OLD.category_id
           AND NOT EXISTS (
               SELECT 1 FROM public.activity_categories
               WHERE category_id = NEW.category_id AND is_active
           ) THEN
            RAISE EXCEPTION 'The selected activity category is not active.';
        END IF;

        IF NEW.organizing_office_id IS DISTINCT FROM OLD.organizing_office_id
           AND NOT EXISTS (
               SELECT 1 FROM public.organizing_offices
               WHERE office_id = NEW.organizing_office_id AND is_active
           ) THEN
            RAISE EXCEPTION 'The selected organizing office is not active.';
        END IF;
    END IF;

    RETURN NEW;
END;
$$;

CREATE OR REPLACE FUNCTION public.fn_block_terminal_activity_session_change()
RETURNS trigger
LANGUAGE plpgsql
AS $$
DECLARE
    v_activity_id bigint;
    v_status varchar(20);
BEGIN
    IF TG_OP = 'UPDATE' AND NEW.activity_id IS DISTINCT FROM OLD.activity_id THEN
        RAISE EXCEPTION 'Activity sessions cannot be moved to another activity.';
    END IF;

    IF TG_OP = 'DELETE' THEN
        v_activity_id := OLD.activity_id;
    ELSE
        v_activity_id := NEW.activity_id;
    END IF;

    SELECT status INTO v_status
    FROM public.activities
    WHERE activity_id = v_activity_id;

    IF v_status IN ('cancelled', 'completed') THEN
        RAISE EXCEPTION 'Activity % is % and its sessions cannot be changed.',
            v_activity_id, v_status;
    END IF;

    IF TG_OP = 'DELETE' THEN
        RETURN OLD;
    END IF;
    RETURN NEW;
END;
$$;

CREATE OR REPLACE FUNCTION public.fn_block_terminal_activity_poster_change()
RETURNS trigger
LANGUAGE plpgsql
AS $$
DECLARE
    v_activity_id bigint;
    v_status varchar(20);
BEGIN
    IF TG_OP = 'UPDATE' AND NEW.activity_id IS DISTINCT FROM OLD.activity_id THEN
        RAISE EXCEPTION 'Activity posters cannot be moved to another activity.';
    END IF;

    IF TG_OP = 'DELETE' THEN
        v_activity_id := OLD.activity_id;
    ELSE
        v_activity_id := NEW.activity_id;
    END IF;

    SELECT status INTO v_status
    FROM public.activities
    WHERE activity_id = v_activity_id;

    IF v_status IN ('cancelled', 'completed') THEN
        RAISE EXCEPTION 'Activity % is % and its poster cannot be changed.',
            v_activity_id, v_status;
    END IF;

    IF TG_OP = 'DELETE' THEN
        RETURN OLD;
    END IF;
    RETURN NEW;
END;
$$;

CREATE OR REPLACE FUNCTION public.fn_verify_initial_activity_history()
RETURNS trigger
LANGUAGE plpgsql
AS $$
DECLARE
    v_count integer;
    v_status varchar(20);
BEGIN
    SELECT count(*), min(to_status)
    INTO v_count, v_status
    FROM public.activity_status_history
    WHERE activity_id = NEW.activity_id
      AND from_status IS NULL;

    IF v_count <> 1 THEN
        RAISE EXCEPTION 'Activity % must have exactly one initial status history row; found %.',
            NEW.activity_id, v_count;
    END IF;

    IF v_status IS DISTINCT FROM NEW.status THEN
        RAISE EXCEPTION 'Activity % initial history status % does not match activity status %.',
            NEW.activity_id, v_status, NEW.status;
    END IF;

    RETURN NULL;
END;
$$;

CREATE OR REPLACE FUNCTION public.fn_require_activity_session_on_activity()
RETURNS trigger
LANGUAGE plpgsql
AS $$
BEGIN
    IF NOT EXISTS (
        SELECT 1 FROM public.activity_sessions
        WHERE activity_id = NEW.activity_id
    ) THEN
        RAISE EXCEPTION 'Activity % must have at least one session.', NEW.activity_id;
    END IF;
    RETURN NULL;
END;
$$;

CREATE OR REPLACE FUNCTION public.fn_require_activity_session_on_session()
RETURNS trigger
LANGUAGE plpgsql
AS $$
DECLARE
    v_activity_id bigint;
BEGIN
    IF TG_OP = 'DELETE' THEN
        v_activity_id := OLD.activity_id;
    ELSE
        v_activity_id := NEW.activity_id;
    END IF;

    IF EXISTS (
        SELECT 1 FROM public.activities WHERE activity_id = v_activity_id
    ) AND NOT EXISTS (
        SELECT 1 FROM public.activity_sessions WHERE activity_id = v_activity_id
    ) THEN
        RAISE EXCEPTION 'Activity % must retain at least one session.', v_activity_id;
    END IF;

    RETURN NULL;
END;
$$;

CREATE OR REPLACE FUNCTION public.fn_protect_append_only()
RETURNS trigger
LANGUAGE plpgsql
AS $$
BEGIN
    RAISE EXCEPTION 'This table is append-only; % is not allowed.', TG_OP;
END;
$$;

CREATE TRIGGER trg_staff_users_set_updated_at
BEFORE UPDATE ON staff_users
FOR EACH ROW EXECUTE FUNCTION public.fn_set_updated_at();

CREATE TRIGGER trg_activity_categories_set_updated_at
BEFORE UPDATE ON activity_categories
FOR EACH ROW EXECUTE FUNCTION public.fn_set_updated_at();

CREATE TRIGGER trg_organizing_offices_set_updated_at
BEFORE UPDATE ON organizing_offices
FOR EACH ROW EXECUTE FUNCTION public.fn_set_updated_at();

CREATE TRIGGER trg_00_activity_terminal_guard
BEFORE UPDATE ON activities
FOR EACH ROW EXECUTE FUNCTION public.fn_block_terminal_activity_update();

CREATE TRIGGER trg_01_activity_reference_immutable
BEFORE UPDATE ON activities
FOR EACH ROW EXECUTE FUNCTION public.fn_guard_activity_reference_immutable();

CREATE TRIGGER trg_02_activity_status_transition
BEFORE UPDATE OF status ON activities
FOR EACH ROW EXECUTE FUNCTION public.fn_validate_activity_status_transition();

CREATE TRIGGER trg_03_activity_lookup_validation
BEFORE INSERT OR UPDATE OF category_id, organizing_office_id ON activities
FOR EACH ROW EXECUTE FUNCTION public.fn_validate_activity_lookups();

CREATE TRIGGER trg_04_activity_set_updated_at
BEFORE UPDATE ON activities
FOR EACH ROW EXECUTE FUNCTION public.fn_set_updated_at();

CREATE TRIGGER trg_05_activity_assign_reference
BEFORE INSERT ON activities
FOR EACH ROW EXECUTE FUNCTION public.fn_assign_activity_reference();

CREATE CONSTRAINT TRIGGER trg_10_activity_initial_history_check
AFTER INSERT ON activities
DEFERRABLE INITIALLY DEFERRED
FOR EACH ROW EXECUTE FUNCTION public.fn_verify_initial_activity_history();

CREATE CONSTRAINT TRIGGER trg_11_activity_requires_session
AFTER INSERT OR UPDATE ON activities
DEFERRABLE INITIALLY DEFERRED
FOR EACH ROW EXECUTE FUNCTION public.fn_require_activity_session_on_activity();

CREATE TRIGGER trg_00_session_terminal_guard
BEFORE INSERT OR UPDATE OR DELETE ON activity_sessions
FOR EACH ROW EXECUTE FUNCTION public.fn_block_terminal_activity_session_change();

CREATE TRIGGER trg_01_session_set_updated_at
BEFORE UPDATE ON activity_sessions
FOR EACH ROW EXECUTE FUNCTION public.fn_set_updated_at();

CREATE CONSTRAINT TRIGGER trg_10_session_requires_session
AFTER DELETE OR UPDATE ON activity_sessions
DEFERRABLE INITIALLY DEFERRED
FOR EACH ROW EXECUTE FUNCTION public.fn_require_activity_session_on_session();

CREATE TRIGGER trg_00_poster_terminal_guard
BEFORE INSERT OR UPDATE OR DELETE ON activity_posters
FOR EACH ROW EXECUTE FUNCTION public.fn_block_terminal_activity_poster_change();

CREATE TRIGGER trg_01_poster_set_updated_at
BEFORE UPDATE ON activity_posters
FOR EACH ROW EXECUTE FUNCTION public.fn_set_updated_at();

CREATE TRIGGER trg_00_activity_status_history_append_only
BEFORE UPDATE OR DELETE ON activity_status_history
FOR EACH ROW EXECUTE FUNCTION public.fn_protect_append_only();

CREATE TRIGGER trg_00_audit_logs_append_only
BEFORE UPDATE OR DELETE ON audit_logs
FOR EACH ROW EXECUTE FUNCTION public.fn_protect_append_only();

RESET ROLE;
