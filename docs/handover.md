# Handover Guide

## 5-Minute Demo Setup

```bash
composer install
npm ci && npm run build
cp .env.example .env
php artisan key:generate
# Set DB_* and SEED_OWNER_PASSWORD in .env
php artisan migrate:fresh --seed
php artisan db:seed --class=DemoDataSeeder
php artisan storage:link
composer dev
```

## Demo Accounts & Owner Rescue

- **Owner**: `khaled` (password from `SEED_OWNER_PASSWORD` in `.env`, default seeded by `OwnerSeeder`).
- **Demo Staff** (seeded by `DemoUsersAndActivitySeeder`, password `password`):
  - `mona.sami` (Reception, 7 pages)
  - `ahmed.farouk` (Accountant, 4 pages)
  - `reem.hussein` (Content Manager, 4 pages)
  - `coach.karim` (Coach, 3 pages)
- **Owner Rescue**: `php artisan access:make-owner {username}`.

## What Is Built

All 10 admin dashboard features are complete: Auth & Access Control, Home Dashboard, Players & Profiles, Coaches & Teams, Schedule & Pitches, Lineup Editor, Attendance & Ratings, Private Bookings, Subscriptions & Billing, POS & Inventory, Finance & Cashbox, Content/Complaints/Trips/Forum/Tournaments, Academy Pages & Banners, Notifications, Users & Activity Log, and System Settings.

## Deliberately Out of Scope (Prepared Services)

Mobile REST API routes and online payment gateway webhooks are out of scope for this handover. The following domain services are already implemented and ready to be called by future API controllers:
- **Read-side repositories**: `AcademyContentRepository`, `BannerRepository`, `AppConfigRepository`, `InboxRepository`
- **Write-side / gateway services**: `DeviceTokenService`, `EnabledPaymentMethods`, `RegisterPlayerForTrip`, `CreatePrivateBooking`, `CreateComplaint`, `ConfirmPayment`

## Prioritized Backlog

1. **Mobile API layer** (Sanctum tokens + endpoints delegating to the prepared repositories/actions above).
2. **Payment gateway integration** (Paymob/Fawry callback controller calling `ConfirmPayment`).
3. **Alpine CSP build** (`@alpinejs/csp` to remove `'unsafe-eval'` from `Content-Security-Policy-Report-Only` and enforce CSP).
4. **Database query optimization** on high-volume views (`/settings`, `/`, `/subscriptions`, `/attendance`) before scaling beyond 5,000 players.
