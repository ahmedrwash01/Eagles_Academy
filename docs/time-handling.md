# Eagles Academy — Timezone & Date Handling (`Africa/Cairo`)

- **Strategy**: `config('app.timezone')` is `Africa/Cairo`. All application timestamps and scheduling windows use `now()`, `today()`, and `CarbonImmutable` in the configured timezone without manual offset arithmetic.
- **Academy Week**: `AcademyWeek` (`Coaches\Support\AcademyWeek`) computes week boundaries from `SettingKey::WeekStartsOn` (default Saturday `6`).
- **DST & Boundaries**:
  - Egypt DST transitions occur at 00:00 (spring forward / fall back). Using `startOfDay()` / `addDays()` / `subMonths()` on `CarbonImmutable` avoids 24-hour drift across DST days.
  - `FinanceRange` (`Finance\Support\FinanceRange`) clips month/year boundaries safely for short months (Feb 28/29) and 30-day months.
  - `RatingPeriod` (`Ratings\Support\RatingPeriod`) clips `rating_deadline_day` to the last day of short months.
- **Scheduler**: All recurring Artisan commands in `Billing`, `Attendance`, `Content`, `Trips`, `Notifications`, and `Activity` use `->withoutOverlapping()`.
