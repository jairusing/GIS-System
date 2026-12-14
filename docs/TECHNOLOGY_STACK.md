# TulongGIS — Technology Stack

| Layer | Technology | Notes |
|---|---|---|
| Environment | XAMPP | Local development server (Apache, PHP) |
| Language | PHP 8.x | Plain PHP, modular structure |
| Database | PostgreSQL 18.6 | Stage 1 foundation; Stage 4 activity pages connected |
| Data Access | PDO | `includes/db.php`; `tulonggis_app` least-privilege role |
| Markup | HTML | Server-rendered via PHP partials |
| Styling | CSS | Custom stylesheet with design tokens |
| Behavior | JavaScript | Plain JS (no frameworks) |
| UI Framework | Bootstrap 5 | Via CDN |
| Icons | Bootstrap Icons | Via CDN |
| Charts | Chart.js | Via CDN (Attendance Summary) |
| Dependencies | Composer | PHP dependencies when needed |
| Documentation | Markdown | Maintained in `docs/` |

## Explicitly Not Used
- Laravel
- React
- Node.js
- Other PHP/web frameworks

## Fonts
- **Host Grotesk** — headings
- **IBM Plex Mono** — supporting text

## Development Approach
- Work incrementally, screen by screen.
- Plain PHP with an organized modular structure.
- Approximately one week to build a polished working prototype.
- Establish and approve the dashboard visual design before other screens.

## Notes
- PostgreSQL 18.6 is connected through `includes/db.php`; Stage 1 schema and verification
  are complete. Activity pages use live records through the Stage 3 service, while dashboard
  sections still use demonstration sample data.
- Composer is available for PHP dependencies but no packages are required yet.
