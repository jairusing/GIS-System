-- TulongGIS Stage 1: provisional reference data.
-- These lists remain subject to barangay confirmation.
-- Run connected to the tulonggis database as a superuser:
--   psql -U postgres -d tulonggis -f database/04_seed_reference_data.sql

\set ON_ERROR_STOP on
SET ROLE tulonggis_owner;

INSERT INTO activity_categories (name) VALUES
    ('Environment'),
    ('Health'),
    ('Community'),
    ('Sports')
ON CONFLICT (name) DO NOTHING;

INSERT INTO organizing_offices (name) VALUES
    ('Barangay Environment Office'),
    ('Barangay Health Center'),
    ('Municipal Agriculture Office'),
    ('Barangay Maintenance Team'),
    ('Sangguniang Kabataan'),
    ('Barangay Council')
ON CONFLICT (name) DO NOTHING;

RESET ROLE;
