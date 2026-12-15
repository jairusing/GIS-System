# TulongGIS — Public / Resident User-Side Audit

- **Audit Date:** 2026-12-15
- **Target:** `http://localhost/TulongGIS/public/` (Desktop `1440×900` & Mobile `390×844`)
- **Scope:** Public resident & volunteer journey only (`activities.php`, `activity-details.php`, `register.php`, `registration-status.php`), audited read-only without creating permanent records.
- **Note on Session Context:** Unauthenticated route/privacy checks were executed via guest HTTP requests; browser DOM/validation checks ran in an existing browser session (guest public rendering of `activities.php` / `activity-details.php` / `register.php` was also verified in earlier public browser passes).

---

## 1. Public Journey & Workflow Results

| Step | Page / Flow | Result | Notes & Evidence |
|---|---|---|---|
| **1. Public root (`/TulongGIS/public/`)** | `index.php` | **UX Defect** | Guest HTTP `GET /TulongGIS/public/` returns `302 Found → login.php` ("Staff sign in") instead of `activities.php`. Residents must visit `activities.php` directly. |
| **2. Browse published activities** | `activities.php` | **PASS** | Guest HTTP `200`; `3` published `[Demo]` activities (`ACT-2026-2002`, `2003`, `2004`) visible; `0` `[DBA-SYNTHETIC]` rows exposed to guests. |
| **3. View activity details & slots** | `activity-details.php?id=4032/4033/4034` | **PASS** | Displays schedules, multi-session list (`ACT-2026-2004` Sessions 1 & 2), locations, deadlines, and live slots (`1 / 40` attendees, `0 / 15` volunteers on `ACT-2026-2002`). |
| **4. Register: Attendee / Volunteer / Both** | `register.php?id=4032/4033/4034` | **PASS (Form & Validation)** | `id=4032` (`both`) shows both radios unchecked; `id=4033` pre-selects `Attendee`; `id=4034` pre-selects `Volunteer`. Empty/invalid submit shows clear top + field-level errors (`age=200` rejected). **Note:** New successful submission was not executed in this turn per read-only rule (previously verified end-to-end on `REG-2026-1000004`). |
| **5. Duplicate prevention & confirmation** | `register.php` → `registration-status.php` | **Verified Previously** | Verified earlier on `REG-2026-1000004` (`Pending` → `An active registration already exists for this resident and activity.`). Not re-submitted in this audit. |
| **6. Registration status lookup** | `registration-status.php` | **PASS** | Tested `REG-2026-1000004` (`Approved` + coordinator note), `REG-2026-0000002` (`Rejected`), and `REG-2026-9999999` (`No registration found`). |
| **7. Full capacity & closed deadline** | `register.php`, `activity-details.php` | **Not Live-Tested** | All `3` `[Demo]` activities have open slots and future deadlines (`2026-12-18`–`20`), so full-capacity and expired-deadline UI states were not triggered live. |

---

## 2. Security & Privacy Verification

- **Published-Only Public Visibility:** Guest `GET` to cancelled `activity-details.php?id=29` and synthetic completed `activity-details.php?id=1` both returned **`HTTP/1.1 404 Not Found`**. `register.php?id=29` returned `200 OK` without pre-selecting activity `29` (only published activities load into `$publishedActivities`).
- **PII Protection on Status Lookup:** Confirmed on `registration-status.php?ref=REG-2026-1000004` and `REG-2026-0000002` that **contact numbers, ages, and purok/addresses are NOT exposed** (only resident name, role, activity, location, first session, timestamps, status, and decision note).
- **Server-Side Validation & Duplicate Prevention:** Enforced in `RegistrationService::submitRegistration()` and `sp_submit_registration` (`23505` unique active registration index).
- **CSRF & Escaping:** All `POST` forms include `auth_csrf_input()` and `auth_verify_csrf()`; all output uses `e()`.

---

## 3. Usability & Civic Ledger UI Audit

- **Strengths:**
  - Consistent Civic Ledger identity (`#eceae5` warm paper, sharp `0px` corners, `Host Grotesk` + `IBM Plex Mono`, restrained blue CTAs).
  - `register.php` groups inputs cleanly (`01 Activity & role`, `02 Resident information`) with clear `*` required markers, optional labels on `Age` and `Purok / address`, and a `Selected activity` summary card.
  - `0` console errors, `0` failed network requests, and `0` horizontal overflow at `390×844` (`html`/`body` width `380px`).
  - `impeccable detect --json public/activities.php public/activity-details.php public/register.php public/registration-status.php` returned `[]`.
- **Usability & UI Issues Found:**
  1. **[High] Public root (`/TulongGIS/public/`) redirects guests to `login.php`:** Ordinary residents typing the base URL hit the Staff Sign In page instead of `activities.php`.
  2. **[Medium] Multi-session summary omission on `register.php?id=4034`:** The `Selected activity` card displays only `Schedule: 21 Dec 2026`, omitting Session 2 (`22 Dec 2026`) and session times.
  3. **[Low] Mobile `<select>` chevron crowding on `register.php` (`390×844`):** Long activity titles (`ACT-2026-2002 — [Demo] Barangay Clean-Up Drive...`) crowd the right dropdown chevron on narrow viewports.
  4. **[Informational] Self-service cancellation:** Residents can look up status on `registration-status.php`, but cannot self-cancel a pending registration online (coordinators handle decisions).

---

## 4. Prioritized Recommendations

1. **High:** In `public/index.php` (or a public landing redirect), route unauthenticated visitors of `/TulongGIS/public/` to `activities.php` instead of `login.php` (keep `login.php` for explicit staff sign-in or protected staff routes).
2. **Medium:** Update the `Selected activity` summary panel in `public/register.php` to display session count/times (e.g., `2 sessions · starts 21 Dec 2026, 1:00 PM`).
3. **Low:** Ensure `.form-select` text truncation/padding prevents overlap with the right chevron on `390×844` mobile screens.
