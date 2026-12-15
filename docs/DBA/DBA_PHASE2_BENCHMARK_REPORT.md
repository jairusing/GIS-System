# TulongGIS — DBA Phase 2 Benchmark & Dataset Report

- **Date:** 2026-12-14
- **Database:** `tulonggis` on PostgreSQL 18.6 (`x86_64-windows`, 64-bit)
- **Dataset script:** [09_generate_dba_dataset.sql](file:///c:/xampp/htdocs/TulongGIS/database/09_generate_dba_dataset.sql)
- **Optimization script:** [10_dba_indexes_and_optimization.sql](file:///c:/xampp/htdocs/TulongGIS/database/10_dba_indexes_and_optimization.sql)
- **Verification script:** [verify_dba_dataset.php](file:///c:/xampp/htdocs/TulongGIS/scripts/verify_dba_dataset.php)
- **Benchmark script:** [benchmark_dba_queries.php](file:///c:/xampp/htdocs/TulongGIS/scripts/benchmark_dba_queries.php)

---

## 1. Synthetic Dataset Summary

All triggers and constraints remained enabled during loading. Synthetic activities were inserted as `'published'` for registration validation and transitioned to `'completed'` afterward so public `activities.php` remains clean.

| Table | Total Rows | Notes |
|---|---|---|
| `residents` | 25,003 | 25,000 synthetic (`[DBA-SYNTHETIC]`) + 3 E2E test rows |
| `activities` | 2,001 | 2,000 synthetic (`completed`) + `ACT-2026-0001` (`cancelled`) |
| `registrations` | **1,000,003** | `600,002` approved, `220,000` pending, `110,001` rejected, `70,000` cancelled |
| `registration_status_history` | **1,000,006** | Populated automatically by `trg_10_registrations_history` |
| **Database size** | **558 MB** | Verified via `pg_database_size('tulonggis')` |

### Integrity Verification (`php scripts/verify_dba_dataset.php`)
- `registrations >= 1,000,000` (`1,000,003`): **PASS**
- `zero duplicate active registrations` (`0`): **PASS**
- `zero capacity overruns` (`0`): **PASS**
- `all registration references match REG-YYYY-NNNNNNN`: **PASS**
- `existing E2E activity ACT-2026-0001 preserved`: **PASS**
- `tulonggis_app still lacks direct INSERT on registrations`: **PASS**

---

## 2. `EXPLAIN (ANALYZE, BUFFERS)` Before vs. After Optimization

Raw plans are saved in [baseline_explain.txt](file:///c:/xampp/htdocs/TulongGIS/docs/DBA/baseline_explain.txt) and [optimized_explain.txt](file:///c:/xampp/htdocs/TulongGIS/docs/DBA/optimized_explain.txt).

| Query | Baseline Plan & Time | Optimized Plan & Time | Improvement |
|---|---|---|---|
| **Q1** (`fn_lookup_registration_by_reference`) | `Parallel Seq Scan` (`574.814 ms`, `5154 hit / 16435 read`) | `Index Scan` on `idx_registrations_reference_upper` (`0.094 ms`, `7 hit / 3 read`) | **~6,115× faster** (`21,589` → `10` buffers) |
| **Q2** (Pending queue top 50) | `Index Scan` + `Incremental Sort` (`4.870 ms`, `316 hit / 54 read`) | `Index Scan` on `idx_registrations_pending_created` (`0.779 ms`, `290 hit / 6 read`) | **~6.25× faster**, eliminated sort |
| **Q3** (Cross-table `ILIKE` search) | `Parallel Seq Scan` + `Hash Join` (`1835.028 ms`) | `Parallel Seq Scan` + `Hash Join` (`1603.363 ms`) | Cross-table `OR` across `r` and `res` prevents single-table GIN index scan unless rewritten with `UNION` |
| **Q4** (`fn_activity_registration_counts` single) | `Index Scan` on `idx_registrations_activity_status_role` (`0.536 ms`, `27 hit`) | `Index Scan` on `idx_registrations_activity_status_role` (`0.478 ms`, `25 hit`) | Already optimal (`< 0.5 ms`) |
| **Q5** (Resident registration history) | `Index Scan` on `idx_registrations_resident` (`0.745 ms`, `188 hit`) | `Index Scan` on `idx_registrations_resident` (`0.831 ms`, `188 hit`) | Already optimal (`< 1 ms`) |

---

## 3. Defense Demonstration Notes

- **No 33-minute reload during defense:** The `1,000,003`-row dataset is already persisted in `tulonggis`. During the defense, run `php scripts\verify_dba_dataset.php` and `php scripts\benchmark_dba_queries.php` (both complete in seconds).
- **Cleanup:** If clean prototype state is needed after defense, run `CALL public.sp_cleanup_dba_synthetic_dataset();` as `postgres` / `tulonggis_owner` to remove only `[DBA-SYNTHETIC]` rows while preserving real and E2E data.
