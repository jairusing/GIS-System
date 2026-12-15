-- TulongGIS DBA Phase 2: Operational query optimization indexes.
-- Apply ONLY AFTER capturing baseline EXPLAIN (ANALYZE, BUFFERS) plans:
--   psql -h 127.0.0.1 -p 5432 -U postgres -d tulonggis --single-transaction -v ON_ERROR_STOP=1 -f database/10_dba_indexes_and_optimization.sql

\set ON_ERROR_STOP on

-- Trigram extension requires superuser for ILIKE '%...%' acceleration on 1M+ rows.
CREATE EXTENSION IF NOT EXISTS pg_trgm;

SET ROLE tulonggis_owner;

-- 1. Registration lookup by reference: matches fn_lookup_registration_by_reference()
--    predicate: WHERE upper(btrim(r.reference)) = upper(btrim(...))
CREATE INDEX IF NOT EXISTS idx_registrations_reference_upper
    ON public.registrations (upper(btrim(reference)));

-- 2. Coordinator pending registration queue (partial index for top-N pending list)
CREATE INDEX IF NOT EXISTS idx_registrations_pending_created
    ON public.registrations (created_at DESC, registration_id DESC)
    WHERE status = 'pending';

-- 3. Substring search acceleration (ILIKE '%...%') on residents and registrations
CREATE INDEX IF NOT EXISTS idx_residents_full_name_trgm
    ON public.residents USING gin (full_name gin_trgm_ops);
CREATE INDEX IF NOT EXISTS idx_residents_contact_trgm
    ON public.residents USING gin (contact_number gin_trgm_ops);
CREATE INDEX IF NOT EXISTS idx_registrations_reference_trgm
    ON public.registrations USING gin (reference gin_trgm_ops);

RESET ROLE;

ANALYZE public.residents;
ANALYZE public.activities;
ANALYZE public.registrations;
