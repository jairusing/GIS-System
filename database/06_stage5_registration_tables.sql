-- TulongGIS Stage 5: resident, registration, and attendance tables, indexes, and triggers.
-- Run connected to the tulonggis database as a superuser:
--   psql -U postgres -d tulonggis -v ON_ERROR_STOP=1 -f database/06_stage5_registration_tables.sql

\set ON_ERROR_STOP on
SET ROLE tulonggis_owner;

CREATE TABLE residents (
    resident_id BIGSERIAL PRIMARY KEY,
    full_name VARCHAR(120) NOT NULL,
    contact_number VARCHAR(30) NOT NULL,
    normalized_contact VARCHAR(20) NOT NULL,
    purok_address VARCHAR(160),
    age SMALLINT,
    created_at TIMESTAMPTZ NOT NULL DEFAULT now(),
    updated_at TIMESTAMPTZ NOT NULL DEFAULT now(),
    CONSTRAINT chk_residents_full_name_nonblank CHECK (btrim(full_name) <> ''),
    CONSTRAINT chk_residents_contact_nonblank CHECK (btrim(contact_number) <> ''),
    CONSTRAINT chk_residents_normalized_contact_nonblank CHECK (btrim(normalized_contact) <> ''),
    CONSTRAINT chk_residents_purok_nonblank CHECK (purok_address IS NULL OR btrim(purok_address) <> ''),
    CONSTRAINT chk_residents_age_range CHECK (age IS NULL OR age BETWEEN 1 AND 120)
);

CREATE TABLE registration_reference_counters (
    reference_year INTEGER PRIMARY KEY,
    last_number INTEGER NOT NULL DEFAULT 0,
    updated_at TIMESTAMPTZ NOT NULL DEFAULT now(),
    CONSTRAINT chk_reg_ref_counters_year CHECK (reference_year BETWEEN 2000 AND 9999),
    CONSTRAINT chk_reg_ref_counters_last_number CHECK (last_number BETWEEN 0 AND 9999999)
);

CREATE TABLE registrations (
    registration_id BIGSERIAL PRIMARY KEY,
    reference VARCHAR(20) NOT NULL UNIQUE,
    activity_id BIGINT NOT NULL,
    resident_id BIGINT NOT NULL,
    participation_role VARCHAR(20) NOT NULL,
    status VARCHAR(20) NOT NULL DEFAULT 'pending',
    is_walk_in BOOLEAN NOT NULL DEFAULT FALSE,
    decision_note TEXT,
    decided_by_user_id BIGINT,
    decided_at TIMESTAMPTZ,
    encoded_by_user_id BIGINT,
    created_at TIMESTAMPTZ NOT NULL DEFAULT now(),
    updated_at TIMESTAMPTZ NOT NULL DEFAULT now(),
    CONSTRAINT fk_registrations_activity
        FOREIGN KEY (activity_id) REFERENCES activities (activity_id)
        ON UPDATE RESTRICT ON DELETE RESTRICT,
    CONSTRAINT fk_registrations_resident
        FOREIGN KEY (resident_id) REFERENCES residents (resident_id)
        ON UPDATE RESTRICT ON DELETE RESTRICT,
    CONSTRAINT fk_registrations_decided_by
        FOREIGN KEY (decided_by_user_id) REFERENCES staff_users (user_id)
        ON UPDATE RESTRICT ON DELETE RESTRICT,
    CONSTRAINT fk_registrations_encoded_by
        FOREIGN KEY (encoded_by_user_id) REFERENCES staff_users (user_id)
        ON UPDATE RESTRICT ON DELETE RESTRICT,
    CONSTRAINT chk_registrations_reference_format
        CHECK (reference ~ '^REG-[0-9]{4}-[0-9]{7}$'),
    CONSTRAINT chk_registrations_role
        CHECK (participation_role IN ('attendee', 'volunteer')),
    CONSTRAINT chk_registrations_status
        CHECK (status IN ('pending', 'approved', 'rejected', 'cancelled')),
    CONSTRAINT chk_registrations_decision_note_length
        CHECK (decision_note IS NULL OR char_length(decision_note) <= 1000)
);

CREATE TABLE registration_status_history (
    history_id BIGSERIAL PRIMARY KEY,
    registration_id BIGINT NOT NULL,
    from_status VARCHAR(20),
    to_status VARCHAR(20) NOT NULL,
    note TEXT,
    changed_by_user_id BIGINT,
    changed_at TIMESTAMPTZ NOT NULL DEFAULT now(),
    CONSTRAINT fk_reg_status_history_registration
        FOREIGN KEY (registration_id) REFERENCES registrations (registration_id)
        ON UPDATE RESTRICT ON DELETE RESTRICT,
    CONSTRAINT fk_reg_status_history_user
        FOREIGN KEY (changed_by_user_id) REFERENCES staff_users (user_id)
        ON UPDATE RESTRICT ON DELETE RESTRICT,
    CONSTRAINT chk_reg_status_history_from
        CHECK (from_status IS NULL OR from_status IN ('pending', 'approved', 'rejected', 'cancelled')),
    CONSTRAINT chk_reg_status_history_to
        CHECK (to_status IN ('pending', 'approved', 'rejected', 'cancelled')),
    CONSTRAINT chk_reg_status_history_note_length
        CHECK (note IS NULL OR char_length(note) <= 1000)
);

CREATE TABLE attendance (
    attendance_id BIGSERIAL PRIMARY KEY,
    registration_id BIGINT NOT NULL UNIQUE,
    status VARCHAR(20) NOT NULL,
    recorded_by_user_id BIGINT NOT NULL,
    recorded_at TIMESTAMPTZ NOT NULL DEFAULT now(),
    updated_at TIMESTAMPTZ NOT NULL DEFAULT now(),
    CONSTRAINT fk_attendance_registration
        FOREIGN KEY (registration_id) REFERENCES registrations (registration_id)
        ON UPDATE RESTRICT ON DELETE RESTRICT,
    CONSTRAINT fk_attendance_recorded_by
        FOREIGN KEY (recorded_by_user_id) REFERENCES staff_users (user_id)
        ON UPDATE RESTRICT ON DELETE RESTRICT,
    CONSTRAINT chk_attendance_status
        CHECK (status IN ('present', 'absent'))
);

CREATE UNIQUE INDEX uq_residents_name_contact
    ON residents (lower(btrim(full_name)), normalized_contact);

CREATE UNIQUE INDEX uq_registrations_active_resident_activity
    ON registrations (activity_id, resident_id)
    WHERE status IN ('pending', 'approved');

CREATE INDEX idx_registrations_activity_status_role
    ON registrations (activity_id, status, participation_role);
CREATE INDEX idx_registrations_resident
    ON registrations (resident_id, created_at DESC);
CREATE INDEX idx_registrations_status_created
    ON registrations (status, created_at DESC);

CREATE INDEX idx_reg_status_history_reg_changed
    ON registration_status_history (registration_id, changed_at DESC);
CREATE INDEX idx_attendance_recorded_by
    ON attendance (recorded_by_user_id);

CREATE OR REPLACE FUNCTION public.fn_next_registration_reference(p_year integer)
RETURNS text
LANGUAGE plpgsql
SECURITY DEFINER
SET search_path = pg_catalog
AS $$
DECLARE
    v_last integer;
BEGIN
    IF p_year IS NULL OR p_year < 2000 OR p_year > 9999 THEN
        RAISE EXCEPTION 'Registration reference year must be between 2000 and 9999.';
    END IF;

    INSERT INTO public.registration_reference_counters AS c (reference_year, last_number, updated_at)
    VALUES (p_year, 1, now())
    ON CONFLICT (reference_year) DO UPDATE
        SET last_number = c.last_number + 1,
            updated_at = now()
    RETURNING last_number INTO v_last;

    RETURN format('REG-%s-%s', p_year, lpad(v_last::text, 7, '0'));
END;
$$;

CREATE OR REPLACE FUNCTION public.fn_assign_registration_reference()
RETURNS trigger
LANGUAGE plpgsql
SECURITY DEFINER
SET search_path = pg_catalog
AS $$
DECLARE
    v_year integer;
BEGIN
    v_year := EXTRACT(YEAR FROM (now() AT TIME ZONE 'Asia/Manila'))::integer;
    NEW.reference := public.fn_next_registration_reference(v_year);
    RETURN NEW;
END;
$$;

CREATE OR REPLACE FUNCTION public.fn_validate_registration_write()
RETURNS trigger
LANGUAGE plpgsql
AS $$
DECLARE
    v_activity public.activities%ROWTYPE;
    v_approved_count integer;
    v_capacity integer;
BEGIN
    IF TG_OP = 'UPDATE' THEN
        IF NEW.reference IS DISTINCT FROM OLD.reference THEN
            RAISE EXCEPTION 'Registration reference is immutable.';
        END IF;

        IF NEW.activity_id IS DISTINCT FROM OLD.activity_id OR NEW.resident_id IS DISTINCT FROM OLD.resident_id THEN
            RAISE EXCEPTION 'Registration activity and resident cannot be changed.';
        END IF;

        IF NEW.status IS DISTINCT FROM OLD.status THEN
            IF NOT (
                (OLD.status = 'pending' AND NEW.status IN ('approved', 'rejected', 'cancelled'))
                OR (OLD.status = 'approved' AND NEW.status = 'cancelled')
            ) THEN
                RAISE EXCEPTION 'Invalid registration status transition from % to %.', OLD.status, NEW.status;
            END IF;
        END IF;
    END IF;

    SELECT * INTO v_activity
    FROM public.activities
    WHERE activity_id = NEW.activity_id;

    IF NOT FOUND THEN
        RAISE EXCEPTION 'Activity % does not exist.', NEW.activity_id;
    END IF;

    IF TG_OP = 'INSERT' AND v_activity.status <> 'published' THEN
        RAISE EXCEPTION 'Registrations are only accepted for published activities.';
    END IF;

    IF (NEW.participation_role = 'attendee' AND v_activity.participation_type NOT IN ('attendees', 'both'))
       OR (NEW.participation_role = 'volunteer' AND v_activity.participation_type NOT IN ('volunteers', 'both')) THEN
        RAISE EXCEPTION 'Participation role % is not allowed for this activity.', NEW.participation_role;
    END IF;

    IF NEW.status = 'approved' AND (TG_OP = 'INSERT' OR OLD.status <> 'approved') THEN
        v_capacity := CASE
            WHEN NEW.participation_role = 'attendee' THEN v_activity.attendee_capacity
            ELSE v_activity.volunteer_capacity
        END;

        IF v_capacity IS NOT NULL THEN
            SELECT count(*)::integer INTO v_approved_count
            FROM public.registrations
            WHERE activity_id = NEW.activity_id
              AND participation_role = NEW.participation_role
              AND status = 'approved'
              AND (TG_OP = 'INSERT' OR registration_id <> NEW.registration_id);

            IF v_approved_count >= v_capacity THEN
                RAISE EXCEPTION 'Activity % capacity for % has been reached.', NEW.activity_id, NEW.participation_role;
            END IF;
        END IF;
    END IF;

    RETURN NEW;
END;
$$;

CREATE OR REPLACE FUNCTION public.fn_record_registration_status_history()
RETURNS trigger
LANGUAGE plpgsql
SECURITY DEFINER
SET search_path = pg_catalog, public
AS $$
BEGIN
    IF TG_OP = 'INSERT' THEN
        INSERT INTO public.registration_status_history (
            registration_id, from_status, to_status, note, changed_by_user_id
        ) VALUES (
            NEW.registration_id, NULL, NEW.status, NEW.decision_note, COALESCE(NEW.decided_by_user_id, NEW.encoded_by_user_id)
        );
    ELSIF NEW.status IS DISTINCT FROM OLD.status THEN
        INSERT INTO public.registration_status_history (
            registration_id, from_status, to_status, note, changed_by_user_id
        ) VALUES (
            NEW.registration_id, OLD.status, NEW.status, NEW.decision_note, NEW.decided_by_user_id
        );
    END IF;

    RETURN NULL;
END;
$$;

CREATE OR REPLACE FUNCTION public.fn_validate_attendance_approved()
RETURNS trigger
LANGUAGE plpgsql
AS $$
DECLARE
    v_status varchar(20);
BEGIN
    SELECT status INTO v_status
    FROM public.registrations
    WHERE registration_id = NEW.registration_id;

    IF v_status IS DISTINCT FROM 'approved' THEN
        RAISE EXCEPTION 'Attendance can only be recorded for approved registrations.';
    END IF;

    RETURN NEW;
END;
$$;

CREATE TRIGGER trg_residents_set_updated_at
BEFORE UPDATE ON residents
FOR EACH ROW EXECUTE FUNCTION public.fn_set_updated_at();

CREATE TRIGGER trg_00_registrations_assign_reference
BEFORE INSERT ON registrations
FOR EACH ROW EXECUTE FUNCTION public.fn_assign_registration_reference();

CREATE TRIGGER trg_01_registrations_validate
BEFORE INSERT OR UPDATE ON registrations
FOR EACH ROW EXECUTE FUNCTION public.fn_validate_registration_write();

CREATE TRIGGER trg_02_registrations_set_updated_at
BEFORE UPDATE ON registrations
FOR EACH ROW EXECUTE FUNCTION public.fn_set_updated_at();

CREATE TRIGGER trg_10_registrations_history
AFTER INSERT OR UPDATE OF status ON registrations
FOR EACH ROW EXECUTE FUNCTION public.fn_record_registration_status_history();

CREATE TRIGGER trg_00_reg_status_history_append_only
BEFORE UPDATE OR DELETE ON registration_status_history
FOR EACH ROW EXECUTE FUNCTION public.fn_protect_append_only();

CREATE TRIGGER trg_00_attendance_validate_approved
BEFORE INSERT OR UPDATE ON attendance
FOR EACH ROW EXECUTE FUNCTION public.fn_validate_attendance_approved();

CREATE TRIGGER trg_01_attendance_set_updated_at
BEFORE UPDATE ON attendance
FOR EACH ROW EXECUTE FUNCTION public.fn_set_updated_at();

RESET ROLE;
