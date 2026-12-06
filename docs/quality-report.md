# Quality Report

- **Modules**: 26
- **Routes**: 197
- **Domain Events**: 39
- **Larastan Level**: 6 (`phpstan.neon` with `phpstan-baseline.neon`)
- **Tests**: 170+ passing (see `composer test`)

## PHP Files & Lines per Module

| Module | PHP Files | Lines |
|---|---|---|
| Academy | 38 | 1554 |
| AcademyPages | 54 | 2556 |
| Access | 59 | 2471 |
| Activity | 12 | 473 |
| Attendance | 43 | 2286 |
| Auth | 9 | 288 |
| Banners | 37 | 1450 |
| Billing | 102 | 5124 |
| Coaches | 41 | 1854 |
| Complaints | 42 | 1877 |
| Content | 34 | 1508 |
| Dashboard | 29 | 1435 |
| Finance | 64 | 2980 |
| Forum | 25 | 1122 |
| Inventory | 28 | 1281 |
| Lineup | 23 | 1143 |
| Notifications | 62 | 3270 |
| Players | 125 | 5615 |
| Pos | 70 | 3407 |
| PrivateBookings | 60 | 3325 |
| Ratings | 39 | 1888 |
| Settings | 28 | 1371 |
| Shared | 91 | 4658 |
| Tournaments | 32 | 1375 |
| Training | 82 | 3979 |
| Trips | 50 | 2558 |

## Ten Largest PHP Files

| File | Lines |
|---|---|
| `app/Modules/Shared/Database/Seeders/DemoTournamentsTripsForumSeeder.php` | 189 |
| `app/Modules/Shared/Database/Seeders/DemoContentAndComplaintsSeeder.php` | 167 |
| `app/Modules/Training/Queries/ScheduleEntries.php` | 150 |
| `app/Modules/Players/Models/Player.php` | 149 |
| `app/Modules/Billing/Pos/SubscriptionPlanSaleHandler.php` | 148 |
| `app/Modules/PrivateBookings/Resources/lang/ar/messages.php` | 148 |
| `app/Modules/PrivateBookings/Resources/lang/en/messages.php` | 148 |
| `app/Modules/Attendance/Queries/WeekAttendance.php` | 147 |
| `app/Modules/Players/Resources/views/partials/profile-header.blade.php` | 147 |
| `app/Modules/PrivateBookings/Pos/PrivatePackageSaleHandler.php` | 147 |

## Application Commands (14)

- `access:make-owner`
- `activity:prune`
- `app:health`
- `attendance:send-reminders`
- `billing:end-freezes`
- `billing:expire-payments`
- `billing:generate-renewals`
- `billing:send-due-reminders`
- `billing:suspend-overdue`
- `content:open-trip-registrations`
- `content:publish-scheduled`
- `notifications:late-payment-reminders`
- `notifications:send-scheduled`
- `notifications:training-reminders`

## Module Dependency Summary

- **Foundation**: Shared, Access, Settings, Academy
- **Core Domain**: Players, Coaches, Training, Billing
- **Documented Allowlisted Modules**: 23
