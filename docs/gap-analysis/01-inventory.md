# 01 — System Inventory & Lifecycle Matrix

> Analysis-only inventory verified against `app/Modules/*` (56 Eloquent models, 39 domain events, 47 `SettingKey` cases, 14 Artisan commands, 17 contracts).

## 1. Entity Lifecycle Matrix

| Entity (Table) | Create | View | Edit | Archive / Delete | Restore | History / Audit |
|---|---|---|---|---|---|---|
| `Branch` (`branches`) | `SaveBranch` | `/settings` | `SaveBranch` | `ToggleBranch` (`is_active`) | `ToggleBranch` | `SettingsUpdated` |
| `User` (`users`) | `CreateUser` | `/users` | `UpdateUser` | `SuspendUser` (`is_active=false`) | `ReactivateUser` | `activity_entries` |
| `Player` (`players`) | `CreatePlayer` | `/players/{player}` | `UpdatePlayer` | `RejectPlayer` / `SuspendPlayer` | `ReactivatePlayer` | `player_transfers`, `activity_entries` |
| `Guardian` (`guardians`) | `CreatePlayer` (inline) | Player profile | No dedicated edit UI | No | No | No |
| `Coach` (`coaches`) | `CreateCoach` | `/coaches` | `UpdateCoach` | `RemoveCoach` (soft-delete) | No UI | No |
| `Team` (`teams`) | `CreateTeam` | `/coaches` | `UpdateTeam` | `DeleteTeam` (soft-delete) | No UI | No |
| `Pitch` (`pitches`) | `CreatePitch` | `/schedule` | `UpdatePitch` | `DeletePitch` | No | No |
| `TrainingSession` (`training_sessions`) | `CreateSession` | `/schedule` | `UpdateSession` | `CancelSession` | No | `cancelled_at` |
| `Fixture` (`fixtures`) | `CreateFixture` | `/schedule`, `/lineup` | `UpdateFixture` | `CancelFixture` | No | `lineup_version` |
| `AttendanceSheet` (`attendance_sheets`) | `SaveAttendance` | `/attendance` | `SaveAttendance` (within lookback) | No | No | `recorded_by` |
| `Rating` (`ratings`) | `SaveRating` | `/attendance` (Ratings tab) | `SaveRating` | No | No | `published_at` |
| `RatingCriterion` (`rating_criteria`) | `CreateCriterion` | `/attendance` | `UpdateCriterion` | `ArchiveCriterion` | No UI | No |
| `PrivateBooking` (`private_bookings`) | `CreateManualPrivateBooking` / `CreatePrivateBooking` | `/private-bookings` | `ChangeBookingCoach` | `CancelPrivateBooking` | No | `PrivateBookingConfirmed` activity |
| `PrivatePackage` (`private_packages`) | `PrivatePackageSeeder` / `UpdateOfferPrices` | `/subscriptions` (Prices) | `UpdateOfferPrices` (price only) | No UI | No | `offer_price_changes` |
| `SubscriptionPlan` (`subscription_plans`) | `SubscriptionPlanSeeder` | `/subscriptions` | `UpdateOfferPrices` (price only) | No UI | No | `offer_price_changes` |
| `Subscription` (`subscriptions`) | `SubscriptionPlanSaleHandler` / `GenerateRenewals` | `/subscriptions`, Player profile | `FreezeSubscription` | `SubscriptionPlanSaleHandler::reverse` | `UnfreezeSubscription` | `subscription_freezes` |
| `Payment` (`payments`) | `RecordPayment` | `/subscriptions`, `/finance` | `ConfirmPayment` / `ExpirePendingPayments` | No refund/void outside POS | No | `PaymentConfirmed` activity |
| `PosShift` (`pos_shifts`) | `OpenShift` | `/pos` | `CloseShift` | Immutable | No | `PosShiftClosed` activity |
| `PosInvoice` (`pos_invoices`) | `CompleteSale` / `HoldInvoice` | `/pos` | `CancelHeldInvoice` | `ReturnInvoice` (full return) | No | `PosInvoicePaid`/`Returned` |
| `InventoryProduct` (`inventory_products`) | `CreateProduct` | `/pos` (Inventory) | `UpdateProduct` | No archive/delete UI | No | `stock_movements` |
| `Expense` (`expenses`) | `RecordExpense` | `/finance` | `UpdateExpense` | `DeleteExpense` | No | `cashbox_entries` (cash) |
| `CashboxEntry` (`cashbox_entries`) | POS / `RecordExpense` / `CloseShift` | `/finance` | Immutable | Immutable | No | Append-only |
| `NewsPost` (`news_posts`) | `SaveNews` | `/content` | `SaveNews` | `DeleteNews` (soft-delete) | No UI | `NewsPublished` |
| `Complaint` (`complaints`) | `ComplaintController@store` / `CreateComplaint` | `/content/complaints` | `ChangeComplaintStatus` / `ReplyToComplaint` | No | No | `complaint_replies` |
| `Trip` (`trips`) | `SaveTrip` | `/content/trips` | `SaveTrip` | `CancelTrip` / `DeleteTrip` | No UI | `TripCancelled` |
| `ForumEvent` (`forum_events`) | `SaveForumEvent` | `/content/forum` | `SaveForumEvent` | `CancelForumEvent` / `DeleteForumEvent` | No UI | No |
| `Competition` (`competitions`) | `CreateCompetition` / `SaveCompetition` | `/content/tournaments` | `SaveCompetition` | `DeleteCompetition` | No | `competition_standings` |
| `AcademySection` / `AcademyItem` | `AcademySectionSeeder` / `SaveItem` | `/academy-pages` | `SaveSection` / `SaveItem` | `DeleteItem` | No | `updated_by` |
| `Banner` (`banners`) | `SaveBanner` | `/banners` | `SaveBanner` | `DeleteBanner` (soft-delete) | No UI | `RecordAdPayment` |
| `AppNotification` (`app_notifications`) | `SendNotification` | `/notifications` | `RetryFailedPushes` | `CancelScheduledNotification` | No | `app_notification_recipients` |

## 2. Navigation, Events, Settings, Commands & Registries

- **Sidebar (`PageKey`, 16 entries)**: `home`, `players`, `coaches`, `schedule`, `private-bookings`, `attendance`, `lineup`, `subscriptions`, `pos`, `finance`, `content`, `academy-pages`, `banners`, `notifications`, `users`, `settings`.
- **Sub-hubs without direct sidebar entries**: `/content/complaints`, `/content/trips`, `/content/forum`, `/content/tournaments` (hosted as tabs under `/content`); `/pos` hosts Inventory & Shift tabs; `/attendance` hosts Ratings; `/subscriptions` hosts Offer Prices.
- **Events (39 total)**: 20 feed `ActivityRule`s, 15 feed `AutomaticNotification` rules, 2 feed `Players` listeners (`CreateKitDeliveries`, `RecordJoinedTransfer`), and 9 have no consumers (see `02-orphans.md`).
- **Settings (`SettingKey`, 47 cases)**: Read via `SettingsRepository` and `AppConfigRepository`.
- **Commands (14)** & **Contracts (17)**: Documented in `docs/commands-and-schedule.md` and `docs/architecture.md`.
