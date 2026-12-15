# TulongGIS — Test Case Register

**Date:** 2026-12-15

| ID | Module | Test Scenario | Role | Expected Result | Actual Result | Status |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| **TC-01** | Auth | Unified login routing (Admin, Coordinator, Resident) | Admin, Coord, Resident | Redirect to role dashboard (`index.php` or `my-registrations.php`) | Redirected accurately with role titles (`Administrator Dashboard`, `Coordinator Dashboard`) | **PASS** |
| **TC-02** | Auth | Invalid credentials & generic error message | Guest | Rejected with `'The username or password is incorrect.'` | Rejected with generic message | **PASS** |
| **TC-03** | Auth | Show/Hide password toggle | Guest | Toggles `password`/`text` without clearing input or submitting | Toggled cleanly, `aria-label` updated | **PASS** |
| **TC-04** | Auth | Rejected / suspended resident login block | Resident | Blocked at `resident_login()` and `resident_user()` | Blocked (`userpogi` rejected test confirmed) | **PASS** |
| **TC-05** | Auth | Brute-force login throttling | Guest | Rate-limited after repeated failures | No throttling implemented (`QA-001`) | **FAIL** |
| **TC-06** | Auth | Inactive (`is_active = false`) account live test | Staff / Resident | Blocked from login | No inactive accounts in DB to test live without mutating data | **NOT TESTED** |
| **TC-07** | Activities | Guest access to cancelled activity (`id=29`) | Guest | HTTP `404` / hidden from public | Returned HTTP `404` (`This activity could not be found`) | **PASS** |
| **TC-08** | Activities | Register on cancelled activity (`id=29`) | Guest | Blocked server-side | `RegistrationConflictException` (`Registration is only open for published activities.`) | **PASS** |
| **TC-09** | Registration | Privacy consent required on signup & registration | Guest / Resident | Missing consent rejected; valid consent recorded atomically | Rejected missing consent; rolled-back valid tests passed | **PASS** |
| **TC-10** | Registration | Duplicate active registration prevention (account + contact) | Resident / Guest | Blocked with `'You already have an active registration for this activity.'` | Blocked across same/diff contact & name; 2-connection concurrency serialized (`1.071s` lock wait) | **PASS** |
| **TC-11** | Registration | Cancelled registration followed by re-registration | Resident | Allowed | Allowed (`REG-2026-1000009` in rolled-back test) | **PASS** |
| **TC-12** | Verification | Pending signup default & registration block | Resident | Defaults to `pending`; can log in/browse, blocked from registering | Confirmed in rolled-back PHP test | **PASS** |
| **TC-13** | Verification | Staff verify/reject/suspend & audit logging | Coord / Admin | Authorized staff updates status + writes `audit_logs`; unauthorized denied | Passed in rolled-back PHP tests & live browser `userpogi` Reject/Verify cycle | **PASS** |
| **TC-14** | Reports | CSV formula injection sanitization | Coord / Admin | Leading `=`, `+`, `-`, `@` prefixed with `'` | Confirmed via `ReportService::sanitizeCsvCell()` | **PASS** |
| **TC-15** | Role Matrix | Coordinator denied `audit-logs.php`; Resident denied `residents.php`/`index.php` | Coord / Resident | HTTP `403` for Coordinator on `audit-logs.php`; Resident redirected | Confirmed in live browser | **PASS** |
| **TC-16** | DB / DBA | `verify_dba_dataset.php` & least-privilege check | System | `9/9` DBA checks pass; `tulonggis_app` has `I=0 U=0 D=0` on all 16 tables | `9/9` PASS (`1,000,007` registrations); `0` direct write grants | **PASS** |
| **TC-17** | Performance | `EXPLAIN ANALYZE` on operational queries | System | Fast operational queries | `op_pending` `1.07ms`, `reg_lookup` `0.29ms`; `fn_operational_dashboard_summary` `607.65ms` (`QA-003`) | **FAIL** |
| **TC-18** | UI / Responsive | 6-viewport check (`1920x1080` to `360x800`) | All | Zero overflow, no sidebar overlap | `768x1024` sidebar peek (`QA-002`) and `index.php` subtitle overflow (`QA-005`) | **FAIL** |
