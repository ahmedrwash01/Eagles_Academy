# Eagles Academy Admin Dashboard

Admin control panel for Eagles Academy, built as a modular monolith with Laravel 12, MySQL 8, Blade, Tailwind CSS v4, and Alpine.js.

## Requirements

- PHP 8.3+ with extensions: `bcmath`, `ctype`, `curl`, `dom`, `fileinfo`, `gd`, `intl`, `mbstring`, `openssl`, `pdo_mysql`, `tokenizer`, `xml`, `zip`
- Composer 2.x
- Node.js 20+ & npm
- MySQL 8.0 (`utf8mb4`)

## Local Setup

```bash
git clone <repository-url> eagles-academy
cd eagles-academy
composer install
npm ci && npm run build
cp .env.example .env
php artisan key:generate
# Configure DB_*, APP_TIMEZONE=Africa/Cairo, and SEED_OWNER_PASSWORD in .env
php artisan migrate --seed
# Optional (local/staging demo data only):
php artisan db:seed --class=DemoDataSeeder
php artisan storage:link
composer dev
```

For production reference data only (idempotent), run `php artisan db:seed --class=ProductionSeeder`.

## Queue Worker & Scheduler

```bash
php artisan queue:work --tries=3 --backoff=10,60,300
php artisan schedule:work
```

## Quality Gates

```bash
composer check
php bin/check-contrast.php
php artisan app:health
```

## Module Map

| Module | Responsibility | Owned Tables |
|---|---|---|
| `Shared` | Module discovery, layout, UI components, `Format`, health check | `sessions`, `cache`, `jobs` |
| `Auth` | Session authentication and login throttling | — |
| `Access` | Users, `PageKey` permissions, `PermissionTemplate`, forced password change | `users`, `user_page_access` |
| `Activity` | Authenticated user activity log and pruning | `activity_entries` |
| `Academy` | Branches, teams, competitions, branch scoping | `branches`, `teams`, `competitions`, `competition_team` |
| `Settings` | System & app settings, branch management, app config read-side | `settings` |
| `Players` | Guardians, players, transfers, kit deliveries, health certificates | `guardians`, `players`, `player_transfers`, `kit_deliveries` |
| `Coaches` | Coach profiles, leave status, card metrics | `coaches` |
| `Training` | Pitches, recurring training sessions, fixtures | `pitches`, `training_sessions`, `fixtures` |
| `Lineup` | Match formations, starters/bench editor, concurrency version lock | `fixture_lineup_players` |
| `Attendance` | Session/fixture attendance sheets and records | `attendance_sheets`, `attendance_records` |
| `Ratings` | Monthly rating criteria and player evaluations | `rating_criteria`, `ratings`, `rating_scores` |
| `PrivateBookings` | Private training packages, bookings, coach/slot suggestion | `private_packages`, `private_bookings` |
| `Billing` | Plans, subscriptions, freezes, payments, sibling discounts | `subscription_plans`, `subscriptions`, `subscription_freezes`, `payments` |
| `Pos` | POS shifts, invoices, returns, checkout orchestration | `pos_shifts`, `pos_invoices`, `pos_invoice_lines` |
| `Inventory` | Products, stock levels, stock movements | `inventory_products`, `stock_levels`, `stock_movements` |
| `Finance` | Expense categories, expenses, append-only cashbox, P&L queries | `expense_categories`, `expenses`, `cashbox_entries` |
| `Content` | News/announcements and shared content tabs | `news_posts` |
| `Complaints` | Parent complaints, categories, replies | `complaint_categories`, `complaints`, `complaint_replies` |
| `Trips` | Trips, registrations, POS integration | `trips`, `trip_registrations` |
| `Forum` | Academy forum events | `forum_events` |
| `Tournaments` | Competition standings and transfers | `competition_standings`, `competition_transfers` |
| `AcademyPages` | Schema-driven app sections and items | `academy_sections`, `academy_items` |
| `Banners` | Home banners, targets, ad revenue tracking | `banners` |
| `Notifications` | Manual/scheduled/automatic notifications, inbox, device tokens | `app_notifications`, `notification_recipients`, `automatic_notification_settings`, `device_tokens` |
| `Dashboard` | Home widget registry and role-filtered dashboard | — |

## Code Conventions

- `declare(strict_types=1);` in every PHP file; `final` classes (except models where noted); thin controllers delegating writes to `Actions/` and reads to `Queries/`.
- Files kept at `<= 150` lines (enforced by `bin/check-file-size.php` with `.file-size-allowlist`).
- Bilingual AR/EN parity (`bin/check-translations.php`) and RTL-safe logical Tailwind utilities (`bin/check-frontend.php`).

## Documentation

- [Architecture & Extension Points](docs/architecture.md)
- [Domain Events](docs/events.md)
- [Permissions & Roles](docs/permissions.md)
- [Data Model](docs/data-model.md)
- [Commands & Schedule](docs/commands-and-schedule.md)
- [Privacy & Personal Data](docs/privacy.md)
- [Deployment & Backups](docs/deployment.md)
- [QA Checklist](docs/qa-checklist.md)
- [Client Decisions](docs/client-decisions.md)
- [Quality Report](docs/quality-report.md)
- [Handover Guide](docs/handover.md)
- [Glossary](docs/glossary.md)
- [Audit Report](docs/audit-report.md)
- [Time Handling](docs/time-handling.md)
- [Architecture Decision Records](docs/adr/001-modular-monolith.md)
