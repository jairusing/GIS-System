# TulongGIS — Known Issues

## Current Issues
- None reported yet.

## Pending Clarifications (not defects)
- Final staff password complexity policy — Stage 2 uses a provisional 12-character minimum.
- Staff login rate-limiting/lockout policy — not implemented; await barangay requirements.
- Staff-account administration screens — accounts are currently seeded/bootstrapped outside the UI.
- Official activity categories and organizing-office options — provisional seeds exist.
- Activity search/filter matching semantics — Pending clarification.
- Activity schedule display formatting — timezone is `Asia/Manila`; display format pending.
- Poster accepted file types and size limits — provisional JPEG/PNG/WebP and 5 MB.
- Attendance chart data grouping/granularity — Pending clarification.
- Registration reference number format — Pending clarification.
- Proof-of-identity accepted file types and size limits — Pending clarification.
- Notification mechanism for registration status — Pending clarification.
- Audit log events, visibility, and retention — Pending clarification.
- Barangay-approved identity-document retention policy — Pending clarification.
- Contact number and age validation rules — Pending clarification.

## Provisional recommendations (awaiting decision)
- Identity documents deleted 30 days after the registration decision, subject to the
  barangay's approved retention policy.
- Poster uploads use JPEG/PNG/WebP with a 5 MB limit until official rules are confirmed.

## Resolved during documentation audit (2026-12-11)
- Dashboard overview statistics/metrics — confirmed.
- Waitlist handling — confirmed: no waitlist.
- Capacity-overflow handling — confirmed: registration closes at capacity.
- Registration deadline enforcement — confirmed: registration closes at the deadline.
- Public/private photo choice — confirmed: Coordinators choose.
- Separate attendee/volunteer capacities — confirmed.
- Resident minimal records / no email initially — confirmed.

## Resolved by Stage 2 authentication (2026-12-13)
- Staff login, logout, first-login password change, session timeout, CSRF protection,
  route protection, and Administrator/Coordinator role checks — implemented.
- Guest access is limited to published activities; draft and management records are not
  exposed. Staff-account creation is CLI-only until an approved administration screen exists.

## Resolved by Stage 1 database foundation (2026-12-12)
- Activity status enumeration and transition matrix — confirmed and enforced.
- Activity reference format and atomic yearly generation — confirmed.
- Activity schema, keys, constraints, indexes, audit append-only protection, and
  least-privilege database roles — implemented and verified.
- Timezone handling — `Asia/Manila` enforced at role, database, and PDO session level.

## Notes
- The approved Civic Ledger dashboard and the preview-only Activity Management UI are
  implemented. The Stage 1 database foundation and Stage 2 authentication are implemented
  and verified. Activity persistence, registration/resident data, and the remaining backend
  workflows are not yet implemented.
- Activity status labels/actions in the UI are still demonstration behavior, but the
  canonical statuses and transitions are now confirmed and enforced in PostgreSQL.
- Activity pages now meet the 11px functional-text floor and 12px helper-text baseline.
  Impeccable still reports the intentional approved cream background and eyebrow kicker;
  these are not treated as defects.
- The shared shell now uses a typographic `TulongGIS` wordmark and a light index rail. No
  logo, monogram, or custom favicon is present; add one only after an approved asset exists.
- The approved dashboard baseline still has pre-existing Impeccable findings (71 at 1440px:
  63 undersized-ui-text, 5 tiny-text, 2 stragglers, 1 cream background). The shell itself
  reports no detector findings. Treat the remaining dashboard findings as a future
  design-system decision, not a regression from the shell or activity work.
