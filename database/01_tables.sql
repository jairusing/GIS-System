-- TulongGIS Stage 1: core tables.
-- Run connected to the tulonggis database as a superuser:
--   psql -U postgres -d tulonggis -f database/01_tables.sql

\set ON_ERROR_STOP on
SET ROLE tulonggis_owner;

CREATE TABLE staff_users (
    user_id BIGSERIAL PRIMARY KEY,
    username VARCHAR(60) NOT NULL UNIQUE,
    full_name VARCHAR(120) NOT NULL,
    password_hash TEXT NOT NULL,
    role VARCHAR(20) NOT NULL,
    is_active BOOLEAN NOT NULL DEFAULT TRUE,
    must_change_password BOOLEAN NOT NULL DEFAULT TRUE,
    last_login_at TIMESTAMPTZ,
    password_changed_at TIMESTAMPTZ,
    created_at TIMESTAMPTZ NOT NULL DEFAULT now(),
    updated_at TIMESTAMPTZ NOT NULL DEFAULT now(),
    CONSTRAINT chk_staff_users_role CHECK (role IN ('administrator', 'coordinator')),
    CONSTRAINT chk_staff_users_username_nonblank CHECK (btrim(username) <> ''),
    CONSTRAINT chk_staff_users_full_name_nonblank CHECK (btrim(full_name) <> ''),
    CONSTRAINT chk_staff_users_password_nonblank CHECK (btrim(password_hash) <> '')
);

CREATE TABLE activity_categories (
    category_id BIGSERIAL PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE,
    is_active BOOLEAN NOT NULL DEFAULT TRUE,
    created_at TIMESTAMPTZ NOT NULL DEFAULT now(),
    updated_at TIMESTAMPTZ NOT NULL DEFAULT now(),
    CONSTRAINT chk_activity_categories_name_nonblank CHECK (btrim(name) <> '')
);

CREATE TABLE organizing_offices (
    office_id BIGSERIAL PRIMARY KEY,
    name VARCHAR(120) NOT NULL UNIQUE,
    is_active BOOLEAN NOT NULL DEFAULT TRUE,
    created_at TIMESTAMPTZ NOT NULL DEFAULT now(),
    updated_at TIMESTAMPTZ NOT NULL DEFAULT now(),
    CONSTRAINT chk_organizing_offices_name_nonblank CHECK (btrim(name) <> '')
);

CREATE TABLE activity_reference_counters (
    reference_year INTEGER PRIMARY KEY,
    last_number INTEGER NOT NULL DEFAULT 0,
    updated_at TIMESTAMPTZ NOT NULL DEFAULT now(),
    CONSTRAINT chk_activity_reference_counters_year CHECK (reference_year BETWEEN 2000 AND 9999),
    CONSTRAINT chk_activity_reference_counters_last_number CHECK (last_number BETWEEN 0 AND 9999)
);

CREATE TABLE activities (
    activity_id BIGSERIAL PRIMARY KEY,
    reference VARCHAR(15) NOT NULL UNIQUE,
    title VARCHAR(120) NOT NULL,
    description TEXT NOT NULL,
    category_id BIGINT NOT NULL,
    organizing_office_id BIGINT NOT NULL,
    location VARCHAR(160) NOT NULL,
    participation_type VARCHAR(20) NOT NULL,
    attendee_capacity INTEGER,
    volunteer_capacity INTEGER,
    registration_deadline TIMESTAMPTZ,
    requires_identity_document BOOLEAN NOT NULL DEFAULT FALSE,
    creator_name VARCHAR(120),
    poster_required BOOLEAN NOT NULL DEFAULT FALSE,
    status VARCHAR(20) NOT NULL DEFAULT 'draft',
    created_by_user_id BIGINT NOT NULL,
    updated_by_user_id BIGINT NOT NULL,
    created_at TIMESTAMPTZ NOT NULL DEFAULT now(),
    updated_at TIMESTAMPTZ NOT NULL DEFAULT now(),
    CONSTRAINT fk_activities_category
        FOREIGN KEY (category_id) REFERENCES activity_categories (category_id)
        ON UPDATE RESTRICT ON DELETE RESTRICT,
    CONSTRAINT fk_activities_office
        FOREIGN KEY (organizing_office_id) REFERENCES organizing_offices (office_id)
        ON UPDATE RESTRICT ON DELETE RESTRICT,
    CONSTRAINT fk_activities_created_by
        FOREIGN KEY (created_by_user_id) REFERENCES staff_users (user_id)
        ON UPDATE RESTRICT ON DELETE RESTRICT,
    CONSTRAINT fk_activities_updated_by
        FOREIGN KEY (updated_by_user_id) REFERENCES staff_users (user_id)
        ON UPDATE RESTRICT ON DELETE RESTRICT,
    CONSTRAINT chk_activities_reference_format
        CHECK (reference ~ '^ACT-[0-9]{4}-[0-9]{4}$'),
    CONSTRAINT chk_activities_title_nonblank CHECK (btrim(title) <> ''),
    CONSTRAINT chk_activities_description_nonblank CHECK (btrim(description) <> ''),
    CONSTRAINT chk_activities_description_length CHECK (char_length(description) <= 1500),
    CONSTRAINT chk_activities_location_nonblank CHECK (btrim(location) <> ''),
    CONSTRAINT chk_activities_participation_type
        CHECK (participation_type IN ('attendees', 'volunteers', 'both')),
    CONSTRAINT chk_activities_attendee_capacity
        CHECK (attendee_capacity IS NULL OR attendee_capacity > 0),
    CONSTRAINT chk_activities_volunteer_capacity
        CHECK (volunteer_capacity IS NULL OR volunteer_capacity > 0),
    CONSTRAINT chk_activities_status
        CHECK (status IN ('draft', 'published', 'postponed', 'cancelled', 'completed')),
    CONSTRAINT chk_activities_creator_name_nonblank
        CHECK (creator_name IS NULL OR btrim(creator_name) <> '')
);

CREATE TABLE activity_sessions (
    session_id BIGSERIAL PRIMARY KEY,
    activity_id BIGINT NOT NULL,
    starts_at TIMESTAMPTZ NOT NULL,
    ends_at TIMESTAMPTZ NOT NULL,
    created_at TIMESTAMPTZ NOT NULL DEFAULT now(),
    updated_at TIMESTAMPTZ NOT NULL DEFAULT now(),
    CONSTRAINT fk_activity_sessions_activity
        FOREIGN KEY (activity_id) REFERENCES activities (activity_id)
        ON UPDATE RESTRICT ON DELETE RESTRICT,
    CONSTRAINT uq_activity_sessions_activity_start UNIQUE (activity_id, starts_at),
    CONSTRAINT chk_activity_sessions_time CHECK (ends_at > starts_at)
);

CREATE TABLE activity_status_history (
    history_id BIGSERIAL PRIMARY KEY,
    activity_id BIGINT NOT NULL,
    from_status VARCHAR(20),
    to_status VARCHAR(20) NOT NULL,
    note TEXT,
    changed_by_user_id BIGINT,
    changed_at TIMESTAMPTZ NOT NULL DEFAULT now(),
    CONSTRAINT fk_activity_status_history_activity
        FOREIGN KEY (activity_id) REFERENCES activities (activity_id)
        ON UPDATE RESTRICT ON DELETE RESTRICT,
    CONSTRAINT fk_activity_status_history_user
        FOREIGN KEY (changed_by_user_id) REFERENCES staff_users (user_id)
        ON UPDATE RESTRICT ON DELETE RESTRICT,
    CONSTRAINT chk_activity_status_history_from
        CHECK (from_status IS NULL OR from_status IN ('draft', 'published', 'postponed', 'cancelled', 'completed')),
    CONSTRAINT chk_activity_status_history_to
        CHECK (to_status IN ('draft', 'published', 'postponed', 'cancelled', 'completed')),
    CONSTRAINT chk_activity_status_history_note_length
        CHECK (note IS NULL OR char_length(note) <= 1000)
);

CREATE TABLE audit_logs (
    audit_id BIGSERIAL PRIMARY KEY,
    actor_user_id BIGINT,
    actor_username VARCHAR(80) NOT NULL,
    action VARCHAR(60) NOT NULL,
    entity_type VARCHAR(40) NOT NULL,
    entity_id BIGINT,
    details JSONB NOT NULL DEFAULT '{}'::jsonb,
    created_at TIMESTAMPTZ NOT NULL DEFAULT now(),
    CONSTRAINT fk_audit_logs_actor
        FOREIGN KEY (actor_user_id) REFERENCES staff_users (user_id)
        ON UPDATE RESTRICT ON DELETE RESTRICT,
    CONSTRAINT chk_audit_logs_actor_username_nonblank CHECK (btrim(actor_username) <> ''),
    CONSTRAINT chk_audit_logs_action_nonblank CHECK (btrim(action) <> ''),
    CONSTRAINT chk_audit_logs_entity_type_nonblank CHECK (btrim(entity_type) <> '')
);

CREATE TABLE activity_posters (
    poster_id BIGSERIAL PRIMARY KEY,
    activity_id BIGINT NOT NULL UNIQUE,
    storage_key TEXT NOT NULL UNIQUE,
    original_name VARCHAR(255) NOT NULL,
    mime_type VARCHAR(80) NOT NULL,
    size_bytes INTEGER NOT NULL,
    uploaded_by_user_id BIGINT NOT NULL,
    uploaded_at TIMESTAMPTZ NOT NULL DEFAULT now(),
    updated_at TIMESTAMPTZ NOT NULL DEFAULT now(),
    CONSTRAINT fk_activity_posters_activity
        FOREIGN KEY (activity_id) REFERENCES activities (activity_id)
        ON UPDATE RESTRICT ON DELETE RESTRICT,
    CONSTRAINT fk_activity_posters_user
        FOREIGN KEY (uploaded_by_user_id) REFERENCES staff_users (user_id)
        ON UPDATE RESTRICT ON DELETE RESTRICT,
    CONSTRAINT chk_activity_posters_storage_key_nonblank CHECK (btrim(storage_key) <> ''),
    CONSTRAINT chk_activity_posters_original_name_nonblank CHECK (btrim(original_name) <> ''),
    CONSTRAINT chk_activity_posters_mime_type
        CHECK (mime_type IN ('image/jpeg', 'image/png', 'image/webp')),
    CONSTRAINT chk_activity_posters_size CHECK (size_bytes BETWEEN 1 AND 5242880)
);

RESET ROLE;
