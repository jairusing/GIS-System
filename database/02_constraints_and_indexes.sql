-- TulongGIS Stage 1: indexes and cross-table constraints.
-- Run connected to the tulonggis database as a superuser:
--   psql -U postgres -d tulonggis -f database/02_constraints_and_indexes.sql

\set ON_ERROR_STOP on
SET ROLE tulonggis_owner;

CREATE UNIQUE INDEX uq_staff_users_username_lower ON staff_users (lower(username));
CREATE UNIQUE INDEX uq_activity_categories_name_lower ON activity_categories (lower(name));
CREATE UNIQUE INDEX uq_organizing_offices_name_lower ON organizing_offices (lower(name));

CREATE UNIQUE INDEX uq_activity_status_history_initial
    ON activity_status_history (activity_id)
    WHERE from_status IS NULL;

CREATE INDEX idx_activity_status_history_activity_changed
    ON activity_status_history (activity_id, changed_at DESC);
CREATE INDEX idx_activity_status_history_changed_by
    ON activity_status_history (changed_by_user_id);

CREATE INDEX idx_activities_status_deadline
    ON activities (status, registration_deadline);
CREATE INDEX idx_activities_category ON activities (category_id);
CREATE INDEX idx_activities_office ON activities (organizing_office_id);
CREATE INDEX idx_activities_registration_deadline ON activities (registration_deadline);
CREATE INDEX idx_activities_created_by ON activities (created_by_user_id);
CREATE INDEX idx_activities_updated_by ON activities (updated_by_user_id);
CREATE INDEX idx_activities_title_lower ON activities (lower(title));

CREATE INDEX idx_activity_sessions_starts_at ON activity_sessions (starts_at);
CREATE INDEX idx_activity_sessions_activity ON activity_sessions (activity_id);

CREATE INDEX idx_activity_posters_uploaded_by ON activity_posters (uploaded_by_user_id);

CREATE INDEX idx_audit_logs_created_at ON audit_logs (created_at DESC);
CREATE INDEX idx_audit_logs_actor_created ON audit_logs (actor_user_id, created_at DESC);
CREATE INDEX idx_audit_logs_entity ON audit_logs (entity_type, entity_id);
CREATE INDEX idx_audit_logs_action ON audit_logs (action);

RESET ROLE;
