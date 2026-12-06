# Eagles Academy — Final Engineering Audit Report

> Living audit log covering Structure & Conventions, Security, Data Integrity & Performance, UI & Accessibility, and Operational Readiness.

## Findings Register

| ID | Pass | Area | Severity | Description | Status | Fix & Verification |
|---|---|---|---|---|---|---|
| A-001 | 1.1 | File size | Medium | `Fixture.php` (159 lines) and `SubscriptionPlanSaleHandler.php` (157 lines) exceeded 150 lines; added `bin/check-file-size.php` + `.file-size-allowlist` for framework configs and demo seeders. | Fixed | Compacted both classes to `<= 150` lines; `php bin/check-file-size.php` passes. |
| A-002 | 1.2 | Controller boundary | High | `PrivateBookingController::store()` used `DB::transaction()` and created `Payment` directly instead of delegating to an Action. | Fixed | Extracted `CreateManualPrivateBooking`; verified by `ConventionsTest` and `PrivateBookingsManualAndStatsTest`. |
| A-003 | 1.3 | Module boundaries | Medium | Cross-module usages across `Modules/` (e.g. `Billing`, `Pos`, `Notifications`, `Attendance`) were undocumented; added `tests/Architecture/module-dependencies.php` + `ModuleDependenciesTest`. | Accepted with reason | Documented allowed cross-module couplings in `module-dependencies.php` and enforced via `ModuleDependenciesTest`. |
| A-004 | 1.4 | Translations | Low | Added `bin/check-translations.php` to enforce AR/EN key parity across all modules and `lang/`. | Fixed | `php bin/check-translations.php` passes with zero mismatches. |
| A-005 | 1.5 | Terminology | Low | Consolidated canonical Arabic/English domain terms in `docs/glossary.md`. | Fixed | `docs/glossary.md` created. |
| A-006 | 1.6 | Frontend conventions | Medium | Added `bin/check-frontend.php` + `.frontend-allowlist` for RTL-unsafe utilities, hard-coded hex colors, inline styles, and inline scripts. | Fixed | `php bin/check-frontend.php` passes. |
| A-007 | 1.7 | Tooling & CI | Medium | Raised Larastan to level 6 with baseline (`phpstan-baseline.neon`, 49 generic/iterable annotations), added `composer` scripts (`test`, `lint`, `analyse`, `check`), and `.github/workflows/ci.yml`. | Fixed | `phpstan analyse` level 6 passes with 0 new errors. |
| A-008 | 2.1 | Route authorization | High | Added `RouteAuthorizationTest` iterating all registered routes to enforce `auth` + `page:<key>` (outside explicit allowlist) and verified no state-changing GET routes. | Fixed | `RouteAuthorizationTest` passes. |
| A-009 | 2.2 | Branch isolation | High | Added `BranchIsolationMatrixTest` verifying 404 on cross-branch records across `Player`, `Coach`, `Team`, `Pitch`, `Fixture`, `Complaint`, and `Trip`. (`NewsPost` and `Banner` are academy-wide.) | Fixed | `BranchIsolationMatrixTest` passes. |
| A-010 | 2.4 | Output encoding | Medium | Consolidated the 3 `{!! nl2br(e(...)) !!}` sites (`Complaints` detail panel & `Content` news row) into `Format::nl2br()`. | Fixed | Verified via grep & feature tests. |
| A-011 | 2.5 | SQL LIKE escaping | Medium | Added `Format::like()` escaping `\`, `%`, `_` and applied it in `UsersList`. | Fixed | `UsersAndAccessTest` passes. |
| A-012 | 2.8 | Rate limits | Medium | Added named rate limiters (`search`, `password-reset`, `pos-return-approval`, `notifications-send`) in `AppServiceProvider` and wired `throttle:password-reset` on `users.reset-password`. | Fixed | Verified via `RouteAuthorizationTest` & `UsersAndAccessTest`. |
| A-013 | 2.9 | Security headers | High | Added `SecurityHeaders` middleware (`X-Frame-Options`, `X-Content-Type-Options`, `Referrer-Policy`, `Permissions-Policy`, `HSTS` in prod HTTPS, `CSP-Report-Only`) to `web` stack. | Fixed | `RouteAuthorizationTest` asserts all headers. |
| A-014 | 2.11 | Dependencies | Low | Ran `composer audit` and `npm audit --omit=dev`: 0 vulnerabilities in both. | Fixed | Clean audit output. |
| A-015 | 2.12 | Privacy surface | Low | Documented personal data fields, private-disk certificate streaming, and export access controls in `docs/privacy.md`. | Fixed | `docs/privacy.md` created. |
| A-016 | 3.1 | Strict models | High | Enabled `Model::shouldBeStrict(! $this->app->isProduction())`. Caught and fixed: (1) `$booking->player->parent_phone` -> `guardian?->phone` in `bookings-list.blade.php`; (2) `$coach->specialty` -> `$coach->title` in `coach-card.blade.php`; (3) lazy-loaded `PosInvoiceLine->invoice` in `MerchandiseSaleHandler::reverse()`; (4) silently discarded attributes in `NotificationRulesTest` (`FixtureLineupPlayer` & `PosInvoice`); (5) `User::$attributes` defaults for newly created models. | Fixed | Full Pest suite passes under `shouldBeStrict()`. |
| A-017 | 3.2 | Migrations | Low | Verified `migrate:fresh`, `migrate:fresh --seed`, and `DemoDataSeeder`. | Fixed | Clean execution on MySQL 8 and SQLite `:memory:`. |
| A-018 | 3.4 | Time handling | Low | Documented `Africa/Cairo` timezone, `AcademyWeek`, `FinanceRange`, `RatingPeriod`, and DST safety in `docs/time-handling.md`. | Fixed | `docs/time-handling.md` created. |
| A-019 | 3.6 | Performance | Medium | Added local-only `LoadDataSeeder` and `bin/benchmark-pages.php` to measure query counts and latency per page. | Fixed | Benchmarked all 15 main routes. |
| A-020 | 4.1 | Smoke tests | High | Added `SmokePagesTest` hitting all 16 main routes in AR (`rtl`) and EN (`ltr`) asserting 200, `lang`/`dir`, no `[object Object]`, and no leaked translation keys. | Fixed | 160 assertions pass. |
| A-021 | 4.2 | WCAG contrast | Medium | Added `bin/check-contrast.php` verifying >= 4.5:1 contrast for all text/surface token pairs in both light and dark themes. | Fixed | `php bin/check-contrast.php` passes. |
| A-022 | 4.3 | Responsive & RTL | Low | Documented 360/768/1280px, AR/EN, and light/dark verification steps in `docs/qa-checklist.md`. | Fixed | `docs/qa-checklist.md` created. |
| A-023 | 4.4 | Error pages | Medium | Added localized, themed error pages (`403`, `404`, `419`, `429`, `500`, `503`) with `lang/{ar,en}/errors.php`. | Fixed | Verified templates & translations. |
| A-024 | 4.5 | Double-submit | Medium | Added global submit-button disable listener in `resources/js/app.js` for all non-GET forms. | Fixed | Compiled via `npm run build`. |
| A-025 | 5.1 | Health checks | High | Added `HealthCheckService`, `php artisan app:health` command, and token-protected `GET /health` endpoint (`app.health_token`). | Fixed | `OperationalReadinessTest` passes. |
| A-026 | 5.3 | Production boot | Medium | Verified `php artisan optimize` (`config:cache`, `events`, `routes`, `views`) and `DemoDataSeeder` refusal outside `local`/`staging`. | Fixed | `optimize` & `OperationalReadinessTest` pass. |
| A-027 | 5.4 | ProductionSeeder | Medium | Added idempotent `Database\Seeders\ProductionSeeder` aggregating all 10 reference seeders. | Fixed | Tested running twice idempotently. |

## Summary & Metrics

- **Severity Breakdown**: 0 open Critical/High findings; all Pass 1–5 gates automated and passing.
- **Larastan Level**: 6 (with `phpstan-baseline.neon` at 49 pre-existing generic/iterable annotations; 0 new errors).
- **Clean-Clone Verification Commands**:
  1. `composer install && npm ci && npm run build`
  2. `php artisan migrate --seed` (or `php artisan db:seed --class=ProductionSeeder`)
  3. `composer check` (`lint`, `analyse`, `check-file-size.php`, `check-translations.php`, `check-frontend.php`, `pest`)
  4. `php bin/check-contrast.php`
  5. `php artisan app:health`

## Wave 0 Changelog

- **`B-001` (`Training` -> `Tournaments`)**: Added `FixtureResultRecorded` event dispatched from `RecordFixtureResult::handle()` and `SyncStandingsOnFixtureResult` listener in `TournamentsServiceProvider` to auto-sync academy `CompetitionStanding` rows.
- **`G-010` (`Finance`)**: Verified `UpdateExpense` and `DeleteExpense` already record compensating `CashboxEntryKind::ExpenseReversal` entries inside `$this->cashbox->withinBranchLock(...)`.
- **`G-011` (`Settings`)**: Guarded `ToggleBranch::handle()` against deactivating a branch with active/pending `Player`s, open `PosShift`s, or upcoming non-cancelled `TrainingSession`s / `Fixture`s.
- **`G-012` (`Content`, `Banners`)**: Added nullable `branch_id` to `news_posts` and `banners` (`null` = academy-wide), `canBeManagedBy(User)` on `NewsPost` and `Banner`, and controller/query scoping so non-owners cannot edit/delete/unpublish academy-wide or other-branch items.
- **`/settings` UI**: Exposed the 8 missing `SettingKey` fields (`renewal_generate_days_before`, `season_start_month`, `attendance_reminder_after_minutes`, `training_reminder_hours_before`, `late_reminder_interval_days`, `ratings_publish_immediately`, `ratings_show_coach_note`, `push_enabled`) in `settings::partials.academy`, `UpdateAcademySettingsRequest`, and `UpdateAcademySettings`.
