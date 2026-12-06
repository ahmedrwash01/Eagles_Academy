# 07 — Implementation Waves

Each wave leaves the system consistent and deployable in 3–4 stages.

## Wave 0 — Real Defects & Data-Safety Fixes (Done)
- **Scope**: Fix `B-001` (auto-sync academy standings on `RecordFixtureResult`), `G-010` (compensating `cashbox_entries` on `UpdateExpense`/`DeleteExpense` — already implemented via `CashboxEntryKind::ExpenseReversal` inside `withinBranchLock`), `G-011` (guard `ToggleBranch` against active players/open shifts/sessions/fixtures), `G-012` (branch-scope `NewsPost` and `Banner` with nullable `branch_id` and `canBeManagedBy`), and expose missing `SettingKey` fields in `/settings`.
- **Why now**: Prevents silent cashbox/standings/branch corruption.
- **Schema impact**: Nullable `branch_id` on `news_posts` and `banners`.
- **Acceptance**: Pest tests for `B-001`, `G-011`, and `G-012` (`Wave0DefectsTest.php`); updated `docs/events.md` & `docs/data-model.md`.

## Wave 1 — Foundations (People, Compliance, Import, Academy Profile, Unified Receipts)
- **Scope**: Guardian CRUD & duplicate merge (`G-007`), `player_documents` + expiry reminders (`G-027`), `player_medical_profiles`, `ReopenPlayer` / `WithdrawPlayer` (`G-014`), bulk Excel player import (`G-026`), Academy Profile settings (logo, receipt header/footer), unified `PaymentReceiptController`, and Trash/Restore (`G-008`).
- **Why now**: Core data hygiene required before growth and reporting.
- **Schema impact**: `guardian_contacts`, `player_documents`, `player_medical_profiles`, new `SettingKey`s.

## Wave 2 — Money & Ledger Completeness
- **Scope**: `RefundPayment` outside POS (`G-017`), `AdjustSubscription` / `CancelSubscription` + sibling discount re-evaluation (`G-015`), `accounting_periods` locking, `cashbox_transfers` (bank deposit/withdrawal), `AdjustStock` (`G-024`), `InventoryPurchase` -> `Expense`, and mid-shift cash drops / partial POS returns (`G-025`).
- **Why now**: Closes accounting gaps before client scale-up.
- **Dependencies**: Wave 0 (`cashbox_entries` integrity) & Wave 1 (unified receipts).

## Wave 3 — Scheduling & Sport Completeness
- **Scope**: `facility_closures` + bulk cancel & `ScheduleEntryCancelled` push (`G-004`, `G-019`), `training_templates`, `substitute_coach_id` (`G-018`), `fixture_player_events` (`G-029`), `player_injuries` history (`G-028`), and `RatingPublished` / `RatingReminderRequested` consumers (`G-002`, `G-003`).
- **Why now**: Eliminates manual one-by-one cancellations and completes match/injury tracking.

## Wave 4 — Enrolment, Growth & Seasons
- **Scope**: `leads` & trial sessions (`G-021`), `teams.capacity` + waitlists, `seasons` entity & rollover (`G-020`), and auto-reactivation option on overdue payment (`G-023`).
- **Dependencies**: Wave 1 (Guardian CRUD & player states).

## Wave 5 — Reports Hub, Global Search, Role Scoping & Staff Alerts
- **Scope**: `PageKey::Reports` (`/reports`: dues ageing, collections, coach workload, pitch utilisation, stock valuation), topbar Global Search (`/search`), coach team-level data scoping (`G-013`), and internal staff alert rules (`ComplaintCreated`, `PrivateBookingRequested`, `G-001`).
- **Dependencies**: Waves 1–4.
