-- TulongGIS DBA Phase 3 (Prepared Only — DO NOT EXECUTE YET)
-- Creates physical replication slot 'raniel_slot' on Primary (Jairus).
-- Run as superuser when ready to initialize Raniel's Standby:
--   psql -h 127.0.0.1 -p 5432 -U postgres -d postgres -v ON_ERROR_STOP=1 -f database/13_phase3_create_replication_slot.sql

\set ON_ERROR_STOP on

SELECT pg_create_physical_replication_slot('raniel_slot')
WHERE NOT EXISTS (
    SELECT 1 FROM pg_replication_slots WHERE slot_name = 'raniel_slot'
);
