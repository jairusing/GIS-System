# TulongGIS — DBA Phase 3 Environment Audit (Read-Only)

- **Date:** 2026-12-14
- **Planned Architecture:** Physical streaming replication (synchronous if feasible)
  - **Primary (Authoritative):** Jairus's laptop (contains `1,000,003` registrations)
  - **Standby:** Raniel's laptop (manual promotion via `SELECT pg_promote();` planned for tomorrow)
- **Audit Scope:** Strictly read-only. No PostgreSQL configuration, services, roles, or application settings were modified.

---

## 1. Jairus's Laptop (Primary) — Verified Findings

| Item | Observed Value |
|---|---|
| **PostgreSQL Version** | `PostgreSQL 18.6 on x86_64-windows, compiled by msvc-19.44.35228, 64-bit` |
| **Binary Path** | `C:\Program Files\PostgreSQL\18\bin` |
| **Data Directory** | `C:\Program Files\PostgreSQL\18\data` |
| **Windows Service** | `postgresql-x64-18` (`State: Running`, `StartMode: Auto`) |
| **Database** | `tulonggis` (owner: `tulonggis_owner`, size: `660 MB`) |
| **Row Counts** | `staff_users`: `2`, `activities`: `2,001`, `residents`: `25,003`, `registrations`: `1,000,003`, `registration_status_history`: `1,000,006` |
| **`pg_is_in_recovery()`** | `false` (Primary) |
| **LAN IP & Port** | Wi-Fi (`Primary_2.4G`): `192.168.254.181/24`; listening on `0.0.0.0:5432` & `[::]:5432` |
| **Network Profile & Firewall** | Wi-Fi profile is **`Public`**; inbound rule `PostgreSQL Remote Access` (`Allow`) is scoped to **`Private`** only (Tailscale is `Private`) |
| **Free Disk Space (`C:`)** | `256.65 GB` |

### PostgreSQL Replication Settings (Primary)

| Setting | Current Value | Context | Readiness |
|---|---|---|---|
| `wal_level` | `replica` | `postmaster` | Ready |
| `max_wal_senders` | `10` | `postmaster` | Ready |
| `max_replication_slots` | `10` | `postmaster` | Ready |
| `hot_standby` | `on` | `postmaster` | Ready |
| `listen_addresses` | `*` | `postmaster` | Ready |
| `port` | `5432` | `postmaster` | Ready |
| `password_encryption` | `scram-sha-256` | `user` | Ready |
| `data_checksums` | `on` | `internal` | Ready (`pg_rewind` supported) |
| `synchronous_commit` | `on` | `user` | Ready |
| `synchronous_standby_names` | `""` | `sighup` | Set to standby `application_name` after standby connects (reload only, no restart) |
| `wal_keep_size` | `0` MB | `sighup` | Recommend `512` MB + physical replication slot |
| `archive_mode` / `wal_log_hints` | `off` / `off` | `postmaster` | Optional (`data_checksums = on` already enables `pg_rewind`) |

### Existing Replication Objects (Primary)
- **Roles with `rolreplication`:** Only `postgres` (`tulonggis_replicator` does not exist yet).
- **Replication slots (`pg_replication_slots`):** `0`.
- **Active connections (`pg_stat_replication`):** `0`.

---

## 2. Raniel's Laptop (Standby) — Pending Audit Commands

Raniel should run the following **read-only** PowerShell commands locally before any replication setup (so we confirm PostgreSQL version compatibility and avoid overwriting any existing database):

```powershell
# 1. PostgreSQL service, binaries, and data directory
Get-CimInstance Win32_Service -Filter "Name LIKE '%postgres%'" | Select-Object Name, State, StartMode, PathName | Format-List

# 2. LAN IP, active network profile, Windows Firewall, and free disk space
Get-NetIPAddress -AddressFamily IPv4 | Where-Object { $_.IPAddress -ne '127.0.0.1' -and $_.PrefixOrigin -ne 'WellKnown' } | Select-Object InterfaceAlias, IPAddress, PrefixLength | Format-Table -AutoSize
Get-NetConnectionProfile | Select-Object Name, InterfaceAlias, NetworkCategory | Format-Table -AutoSize
Get-NetFirewallRule -Enabled True -Direction Inbound | Where-Object { $_.DisplayName -match 'postgres|5432' } | Select-Object DisplayName, Profile, Action | Format-Table -AutoSize
Get-PSDrive C | Select-Object Name, @{N='FreeGB';E={[math]::Round($_.Free/1GB,2)}}

# 3. Connectivity test to Jairus's Primary (192.168.254.181:5432)
Test-NetConnection -ComputerName 192.168.254.181 -Port 5432

# 4. PostgreSQL version, existing databases, and recovery state (prompts for postgres password)
$psql = 'C:\Program Files\PostgreSQL\18\bin\psql.exe'
& $psql -h 127.0.0.1 -p 5432 -U postgres -d postgres -c "SELECT version(), pg_is_in_recovery();"
& $psql -h 127.0.0.1 -p 5432 -U postgres -d postgres -c "SELECT datname, pg_size_pretty(pg_database_size(datname)) AS size FROM pg_database WHERE NOT datistemplate ORDER BY datname;"
```

---

## 3. Compatibility & Synchronous Replication Feasibility

- **PostgreSQL binary compatibility:** Raniel's laptop **must** run PostgreSQL **18.x (`x86_64-windows`, 64-bit)** for physical streaming replication (`pg_basebackup`) from Jairus's PostgreSQL 18.6 cluster.
- **Synchronous replication feasibility:** **Feasible without restarting Jairus's Primary.**
  - `wal_level = replica`, `synchronous_commit = on`, and `synchronous_standby_names` (`sighup`) are already supported.
  - Once Raniel's Standby connects with `application_name=raniel_standby` in `primary_conninfo`, setting `synchronous_standby_names = 'raniel_standby'` + `SELECT pg_reload_conf();` enables synchronous streaming replication so both servers have matching committed data.
  - **Operational caution:** While `synchronous_standby_names` is non-empty, writes on Jairus's Primary will wait if Raniel's Standby disconnects. Only enable `synchronous_standby_names` once Raniel's Standby is actively streaming, and clear it if Raniel goes offline outside demo/testing.

---

## 4. Blockers & Risks Identified

1. **Firewall profile mismatch on Jairus's laptop (Blocker):** Wi-Fi (`192.168.254.181`) is currently `Public`, whereas the `PostgreSQL Remote Access` firewall rule only allows `Private`. Either switch Wi-Fi to `Private` on both laptops (or update the firewall rule for the active network/subnet).
2. **Raniel's existing data unknown (Blocker):** `pg_basebackup` replaces the Standby's entire PostgreSQL data directory. Raniel must back up or confirm no important databases exist in his local PostgreSQL cluster before `pg_basebackup`.
3. **Same-subnet LAN IP on defense day:** If Jairus and Raniel switch Wi-Fi networks on Wednesday (defense), LAN IPs may change; verify `pg_hba.conf`, `primary_conninfo`, and `config/database.php` hosts/IPs on the defense network.

---

## 5. Recommended Setup Sequence (Awaiting Approval)

1. Collect Raniel's read-only audit output and confirm no conflicting databases need backup on Raniel's laptop.
2. Fix the Windows Firewall profile/rule on both laptops and verify `Test-NetConnection 192.168.254.181 -Port 5432` succeeds from Raniel's laptop.
3. On **Jairus (Primary):** Create `tulonggis_replicator` (`LOGIN REPLICATION`), create physical slot `raniel_slot`, add `host replication tulonggis_replicator <RANIEL_IP>/32 scram-sha-256` (plus app `host tulonggis tulonggis_app <RANIEL_IP>/32 scram-sha-256` if needed) to `pg_hba.conf`, set `wal_keep_size = 512MB`, and reload config (`pg_reload_conf()`).
4. On **Raniel (Standby):** Back up any needed local DBs, stop `postgresql-x64-18`, clear/move old `data` directory, run `pg_basebackup -h 192.168.254.181 -p 5432 -U tulonggis_replicator -D "C:\Program Files\PostgreSQL\18\data" -Fp -Xs -P -R -S raniel_slot`, set `application_name=raniel_standby` in `primary_conninfo`, and start `postgresql-x64-18`.
5. Verify `pg_stat_replication` (`state = 'streaming'`) on Jairus and `pg_is_in_recovery() = true` on Raniel, then enable `synchronous_standby_names = 'raniel_standby'` + `pg_reload_conf()` on Jairus (`sync_state = 'sync'`).
6. Tomorrow's failover drill: update PHP (`includes/db.php` / `config/database.php`) with both hosts + `target_session_attrs=read-write`, stop Jairus's Primary, promote Raniel (`SELECT pg_promote();` / verify `pg_is_in_recovery() = false`), verify PHP reconnects to Raniel, and document `pg_rewind` resynchronization to prevent split-brain.
