# TulongGIS — User Roles and Permissions

## 1. Roles

### Administrator
- Has all Coordinator permissions.
- Additionally manages staff accounts.
- Additionally manages system settings.

### Coordinator
- Manages activities, registrations, attendance, documentation, and reports.
- Any Coordinator can manage any activity (activities are shared).

### Guest
- Public visitor.
- Can browse published activities.
- Can register for activities without an account.

### Residents
- Residents do not need accounts in the initial prototype.
- Residents interact through the public registration form only.

## 2. Permission Matrix

| Capability | Administrator | Coordinator | Guest | Resident |
|---|---|---|---|---|
| Browse published activities | Yes | Yes | Yes | Yes |
| Register for an activity (no account) | Yes | Yes | Yes | Yes |
| Publish activity | Yes | Yes | No | No |
| Edit activity | Yes | Yes | No | No |
| Postpone activity | Yes | Yes | No | No |
| Cancel activity | Yes | Yes | No | No |
| Complete activity | Yes | Yes | No | No |
| Approve/reject registration | Yes | Yes | No | No |
| Encode walk-in registration | Yes | Yes | No | No |
| Record attendance (Present/Absent) | Yes | Yes | No | No |
| Add accomplishment summary / photos | Yes | Yes | No | No |
| Set photo public/private | Yes | Yes | No | No |
| View resident participation/volunteer history | Yes | Yes | No | No |
| View identity documents (no download) | Yes | Yes | No | No |
| Manage staff accounts | Yes | No | No | No |
| Manage system settings | Yes | No | No | No |
| View audit logs | Pending clarification | Pending clarification | No | No |

## 3. Notes
- "Any Coordinator can manage any activity" — there is no per-Coordinator ownership restriction.
- Individual staff accounts are required even when staff share computers.
- Identity documents are viewable only by authorized staff and cannot be downloaded.
- Exact audit log visibility for Coordinators is **Pending clarification**.
