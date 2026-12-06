# 02 — Orphans, Dead Ends & Domain Bypasses

## 1. Events With No Consumers

| Event | Dispatched By | Gap |
|---|---|---|
| `Complaints\Events\ComplaintCreated` | `CreateComplaint` | No listener, no notification, no activity rule (`G-001`) |
| `Forum\Events\ForumEventPublished` | `SaveForumEvent` | No notification or activity rule |
| `PrivateBookings\Events\PrivateBookingRequested` | `CreatePrivateBooking` | No staff alert/notification rule |
| `Ratings\Events\RatingPublished` | `PublishRating`, `PublishAllMonthRatings` | No parent push notification rule (`G-002`) |
| `Ratings\Events\RatingReminderRequested` | `SendRatingReminder` | No push/mail delivery listener (`G-003`) |
| `Training\Events\ScheduleEntryScheduled` | `CreateSession`, `CreateFixture` | No consumer |
| `Training\Events\ScheduleEntryRescheduled` | `UpdateSession`, `UpdateFixture` | No parent/coach reschedule notification (`G-004`) |
| `Training\Events\ScheduleEntryCancelled` | `CancelSession`, `CancelFixture` | No parent/coach cancellation notification (`G-004`) |
| `Billing\Events\SubscriptionReminderRequested` | `RemindSubscription` | No push/SMS delivery listener (`G-005`) |

## 2. Actions / Capabilities Without UI or HTTP Routes

| Action / Service | Module | Status |
|---|---|---|
| `RecordBannerClick`, `RecordBannerView`, `RecordNewsView` | `Banners`, `Content` | Prepared for future Mobile API; `views_count`/`clicks_count` always `0` in admin UI until API exists |
| `CreateComplaint`, `CreatePrivateBooking`, `RegisterPlayerForTrip`, `ResetGuardianPassword` | `Complaints`, `PrivateBookings`, `Trips`, `Players` | App-side write Actions prepared for Mobile API |
| `IssueStock`, `RestockStock` | `Inventory` | Standalone Actions with 1 reference; stock is mutated via `InventoryService` / `AddStock` (`G-006`) |
| `Guardian` CRUD & merge | `Players` | `guardians` table has `name`, `phone`, `address`, `locale`; no `/guardians` edit or merge screen (`G-007`) |
| `SoftDeletes` restore | `Coaches`, `Academy`, `Content`, `Trips`, `Forum`, `Banners`, `Training` | `SoftDeletes` trait present on models, but zero restore routes/UI exist (`G-008`) |

## 3. Settings Keys Not Editable in `/settings` UI

While all 47 `SettingKey` cases are read in code, the following keys have **no input** in `Settings/Resources/views/partials/{academy,app}.blade.php`:
- `RenewalGenerateDaysBefore` (read by `GenerateRenewals`)
- `SubscriptionFeaturesAr` / `SubscriptionFeaturesEn` (read by `AppConfigRepository` / `Billing`)
- `AttendanceReminderAfterMinutes` (read by `SendAttendanceReminders`)
- `RatingsPublishImmediately` / `RatingsShowCoachNote` (edited on Ratings screen or missing from `/settings`)
- `SeasonStartMonth` (read by `SeasonBoundaries`)
- `TrainingReminderHoursBefore`, `LateReminderIntervalDays`, `PushEnabled` (notification timing/global push kill switch not exposed in `/settings` UI) (`G-009`)

## 4. UI / Domain Rule Bypasses & Dead Ends

- **`G-010` (High) — Cashbox & Expense Editing Bypass**: `UpdateExpense` and `DeleteExpense` (`Finance`) mutate `expenses` rows, but `cashbox_entries` is append-only; editing or deleting a past cash expense does not append a compensating cashbox reversal entry (verified in `Finance/Actions/UpdateExpense.php` and `DeleteExpense.php`).
- **`G-011` (High) — Branch Deactivation Orphaned Records**: `ToggleBranch` (`Settings/Actions/ToggleBranch.php`) only checks that another active branch exists; it does not check or warn about active players, scheduled sessions, open POS shifts, or staff assigned to the deactivated branch.
- **`G-012` (Medium) — `Banner` & `NewsPost` Not Branch-Scoped**: `Banner` and `NewsPost` lack `BelongsToBranch`, so a single-branch manager with `banners` or `content` access can edit/delete academy-wide banners and news.
- **`G-013` (Medium) — Coach Role Data Scoping**: Coaches granted `PageKey::Schedule`, `Attendance`, or `Lineup` see **all teams** in their branch rather than only their own assigned teams (`Coach` -> `Team`), because `EnsurePageAccess` only gates routes by page key.
- **`B-001` (Bug) — `RecordFixtureResult` vs `SyncAcademyStandings`**: `Training/Actions/RecordFixtureResult` records match scores on `fixtures`, whereas `Tournaments/Actions/SyncAcademyStandings` must be triggered manually on `/content/tournaments` and does not auto-sync when a fixture result is saved.
