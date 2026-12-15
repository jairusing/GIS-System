# TulongGIS — DBA Phase 3 Replication, Failover & Recovery Plan (Prepared Only)

- **Primary (Authoritative):** Jairus (`192.168.254.181`, port `5432`, PostgreSQL 18.6, service `postgresql-x64-18`, data dir `C:\Program Files\PostgreSQL\18\data`, DB `tulonggis`, `660 MB`)
- **Standby:** Raniel (`<RANIEL_IP>`, port `5432`, PostgreSQL 18.x 64-bit required)
- **Status:** **Prepared only — NOT executed.**

---

## 1. Primary Configuration & Firewall Audit

- **`postgresql.conf`:** Clean defaults (`listen_addresses = '*'`, `port = 5432`, `max_connections = 100`, `max_wal_size = 1GB`). Effective replication defaults: `wal_level = replica`, `max_wal_senders = 10`, `max_replication_slots = 10`, `hot_standby = on`, `password_encryption = scram-sha-256`, `data_checksums = on`, `synchronous_commit = on`. Zero conflicting or duplicate settings.
- **`postgresql.auto.conf`:** Empty (no `ALTER SYSTEM` overrides).
- **`pg_hba.conf`:** Allows `scram-sha-256` on `127.0.0.1/32` and `::1/128` for `all` and `replication`, plus an unrelated `campus_borrowing` entry for `10.186.57.20/32`. No replication entries for Raniel exist yet.
- **Windows Firewall:** Existing rule `PostgreSQL Remote Access` (`Allow`, `Private` profile, `TCP Any`) only permits `RemoteAddress = 10.186.57.20`, while Wi-Fi (`Primary_2.4G`) is `Public`. A dedicated IP-scoped rule for `<RANIEL_IP>` on port `5432` is required.
- **Backup Verified:** `backups/pre_performance/tulonggis_pre_performance.dump` (`22,736,322` bytes, `260` TOC entries, PostgreSQL 18.6 custom format) is readable via `pg_restore -l`.

---

## 2. Prepared Role, Slot, Password & `pg_hba.conf` Snippets

### Secure Password Generation (In-Memory Only)
Generate a 24-character random password in PowerShell memory without saving it to disk, scripts, or chat:
```powershell
$bytes = New-Object byte[] 18
[System.Security.Cryptography.RandomNumberGenerator]::Create().GetBytes($bytes)
$repPass = [Convert]::ToBase64String($bytes)
```
Pass `$repPass` directly to [12_phase3_create_replicator.sql](file:///c:/xampp/htdocs/TulongGIS/database/12_phase3_create_replicator.sql) via `psql -v rep_password="$repPass"`, and clear `$repPass = $null` when done (or enter it interactively with `\password tulonggis_replicator`).

### Prepared SQL Scripts (Not Executed)
- Role creation: [12_phase3_create_replicator.sql](file:///c:/xampp/htdocs/TulongGIS/database/12_phase3_create_replicator.sql) (`tulonggis_replicator` — `LOGIN REPLICATION`, no table privileges).
- Slot creation: [13_phase3_create_replication_slot.sql](file:///c:/xampp/htdocs/TulongGIS/database/13_phase3_create_replication_slot.sql) (`raniel_slot`).

### Exact `pg_hba.conf` Entries to Append (on Jairus, after backing up `pg_hba.conf`)
```text
# TulongGIS DBA Phase 3: Standby replication and failover app connectivity
host    replication     tulonggis_replicator    <RANIEL_IP>/32          scram-sha-256
host    tulonggis       tulonggis_app           <RANIEL_IP>/32          scram-sha-256
```

---

## 3. Synchronous Replication & Disconnect Mitigation

- **How it works:** Once Raniel connects with `application_name=raniel_standby`, enabling `ALTER SYSTEM SET synchronous_standby_names = 'raniel_standby';` + `SELECT pg_reload_conf();` ensures every committed write on Jairus is flushed to Raniel before returning success (`sync_state = 'sync'`).
- **Avoiding blocked writes if Standby disconnects:**
  - If Raniel disconnects while `synchronous_standby_names = 'raniel_standby'`, writes on Jairus wait for acknowledgment.
  - **Immediate mitigation on Primary:** Run `ALTER SYSTEM RESET synchronous_standby_names; SELECT pg_reload_conf();` (no restart needed) to resume local writes immediately, and only re-enable `synchronous_standby_names` when Raniel is streaming.
  - **Also set `wal_keep_size = '512MB'`** alongside `raniel_slot` (and monitor `pg_replication_slots` so an abandoned slot doesn't fill disk indefinitely).

---

## 4. Controlled Failover Procedure (Keeping Apache Running on Jairus)

1. **Before failover (during Phase 3 setup):** Configure PHP (`config/database.php` + `includes/db.php`) to use both hosts in libpq/PDO format: `host=192.168.254.181,<RANIEL_IP>;port=5432,5432;dbname=tulonggis;...;target_session_attrs=read-write`.
2. **Keep XAMPP Apache running on Jairus.** Stop **only** PostgreSQL on Jairus (`Stop-Service postgresql-x64-18` in elevated PowerShell).
3. **Verify Standby before promotion:** On Raniel, confirm `SELECT pg_is_in_recovery();` is `true` and all committed rows match.
4. **Promote Raniel (Week 14 manual procedure):**
   ```sql
   SELECT pg_promote();
   SELECT pg_is_in_recovery(); -- must return false
   ```
5. **Verify PHP reconnect:** Refresh TulongGIS (`http://localhost/TulongGIS/public/login.php` or `activities.php`) on Jairus's Apache. PDO attempts `192.168.254.181` (down), falls through to `<RANIEL_IP>` (`target_session_attrs=read-write` succeeds because Raniel is now writable Primary), and continues serving both reads and writes.

---

## 5. Recovery & Split-Brain Prevention (Rebuilding Old Primary as Standby)

- **Never restart Jairus's old `postgresql-x64-18` directly as a Primary** while Raniel is promoted (split-brain risk) or as a Standby without rewinding/rebuilding (timeline divergence).
- **Option A — Fast resync with `pg_rewind` (supported because `data_checksums = on`):**
  1. Ensure Jairus's `postgresql-x64-18` is stopped.
  2. Run `pg_rewind --target-pgdata="C:\Program Files\PostgreSQL\18\data" --source-server="host=<RANIEL_IP> port=5432 user=postgres dbname=postgres"` from Jairus.
  3. Create `standby.signal` in `C:\Program Files\PostgreSQL\18\data\` and set `primary_conninfo` in `postgresql.auto.conf` pointing to `<RANIEL_IP>` as `tulonggis_replicator`.
  4. Start `postgresql-x64-18` on Jairus and verify `SELECT pg_is_in_recovery();` returns `true`.
- **Option B — Full rebuild with `pg_basebackup`:** Move/clear Jairus's `data` dir and run `pg_basebackup -R` from `<RANIEL_IP>` if `pg_rewind` cannot find a common WAL point.

---

## 6. Safe Rollback Procedure for Primary-Side Changes

Every Primary-side change is cleanly reversible:
1. **Sync / WAL settings:** `ALTER SYSTEM RESET synchronous_standby_names; ALTER SYSTEM RESET wal_keep_size; SELECT pg_reload_conf();`
2. **Replication slot:** `SELECT pg_drop_replication_slot('raniel_slot');`
3. **Replication role:** `DROP ROLE IF EXISTS tulonggis_replicator;`
4. **`pg_hba.conf`:** Restore `pg_hba.conf.bak` (copied before editing) and run `SELECT pg_reload_conf();`.
5. **Windows Firewall:** `Remove-NetFirewallRule -DisplayName "PostgreSQL Standby Raniel"`
6. **PHP config (`config/database.php` / `includes/db.php`):** Revert to single-host `127.0.0.1` connection.
