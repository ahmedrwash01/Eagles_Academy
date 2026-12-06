# 05 — Missing Domain Concepts & Design Sketches

Every hypothesis verified against `app/Modules/*`.

## 1. People & Compliance

| Concept | Verdict | Importance | Design Sketch (Entities, Rules, UI, Permissions) & Effort |
|---|---|---|---|
| Guardians as first-class records (edit, merge, secondary, pick-up) | **Partial** (`guardians` table exists, no CRUD/merge UI) | **Must** | Add `GuardiansController`, `MergeGuardians` Action, `guardian_contacts` (secondary/pick-up) under `PageKey::Players` (`/players/guardians`). Effort: **M** |
| Emergency contacts, medical notes & allergies (restricted) | **Missing** | **Must** | Add `player_medical_profiles` (allergies, conditions, emergency phone) gated by `players.medical.view` permission. Effort: **S** |
| Player photo & multi-type documents with expiry | **Partial** (only `health_certificate_path` & `expires_on`) | **Must** | Add `player_documents` (`type`: birth_cert, guardian_id, consent, health_cert; `expires_on`, private disk) + daily expiry reminder command. Effort: **M** |
| Player states (`withdrawn`, `graduated`, `on_hold`) & PII audit | **Partial** (only `pending`, `active`, `rejected`, `suspended`) | **Should** | Extend `PlayerStatus` enum + `ReopenPlayer` / `WithdrawPlayer` Actions; record PII diffs in `activity_entries`. Effort: **S** |

## 2. Enrolment & Growth

| Concept | Verdict | Importance | Design Sketch & Effort |
|---|---|---|---|
| Leads, inquiries & trial sessions with conversion | **Missing** | **Should** | Add `leads` (`status`: new, contacted, trial_booked, converted, lost) + `ConvertLeadToPlayer` under `Players` tab. Effort: **M** |
| Waitlists & team capacity | **Missing** | **Could** | Add `teams.capacity` + `team_waitlists` FIFO queue checked in `ActivatePlayer`. Effort: **S** |
| Bulk spreadsheet import (players/guardians) & bulk team moves | **Missing** | **Must** | Add `ImportPlayersAction` (Maatwebsite Excel preview + dry-run validation) and bulk team-transfer form on `/players`. Effort: **M** |
| First-class `Season` entity & rollover | **Partial** (`SettingKey::SeasonStartMonth` only) | **Should** | Add `seasons` (`starts_on`, `ends_on`, `is_active`), `RolloverSeason` Action (age-group promotion, freeze counter reset). Effort: **M** |

## 3. Scheduling & Facilities

| Concept | Verdict | Importance | Design Sketch & Effort |
|---|---|---|---|
| Weekly training templates per team | **Partial** (`CreateSession` has ad-hoc recurrence) | **Should** | Add `training_templates` (`team_id`, `day_of_week`, `start_time`, `pitch_id`) + `GenerateWeekSessions`. Effort: **M** |
| Closure calendar (holidays, maintenance, Ramadan hours) | **Missing** | **Must** | Add `facility_closures` (`branch_id`, `pitch_id`, `starts_at`, `ends_at`, `reason`) + bulk cancel & `ScheduleEntryCancelled` push. Effort: **M** |
| Substitute coach per session & coach availability | **Missing** | **Should** | Add `training_sessions.substitute_coach_id` and `coach_availabilities` checked by `ConflictDetector`. Effort: **S** |
| External pitch rental to third parties | **Missing** | **Could** | Add `pitch_rentals` (`pitch_id`, `renter_name`, `starts_at`, `ends_at`, `payment_id`) feeding `ConflictDetector` & `Finance`. Effort: **M** |

## 4. Money, Inventory & POS

| Concept | Verdict | Importance | Design Sketch & Effort |
|---|---|---|---|
| Subscription adjustments (cancel, plan change, waiver, proration) | **Partial** (only `FreezeSubscription`) | **Must** | Add `AdjustSubscription` / `CancelSubscription` Actions + `waiver_percent` on `subscriptions`. Effort: **M** |
| Partial payments, credit balances & non-POS refunds | **Missing** | **Must** | Add `player_credits` ledger + `RefundPayment` Action (`owner` only, writes compensating `cashbox_entries`). Effort: **M** |
| Unified receipts for every confirmed payment | **Partial** (POS `receipt.blade.php` only) | **Must** | Add `PaymentReceiptController` rendering unified receipt for any `PaymentStatus::Confirmed` row. Effort: **S** |
| Late-fee policy, installments, payees/vendors, recurring expenses | **Missing** | **Could** | Add `vendors`, `recurring_expenses`, and `payment_installments` under `Finance` / `Billing`. Effort: **L** |
| Cashbox <-> Bank deposits/withdrawals & period closing/locking | **Missing** | **Must** | Add `cashbox_transfers` (bank deposit/withdrawal) and `accounting_periods` (`closed_at`) blocking edits to closed months. Effort: **M** |
| Coach payroll, inventory purchases, stock adjustments, cost/margin | **Partial** (`StockMovement` exists, no purchase/adjustment UI) | **Should** | Add `AdjustStock` Action (with reason), `inventory_products.cost_price`, `InventoryPurchase` linked to `Expense`, and coach payroll summary. Effort: **M** |
| POS partial returns, exchanges & mid-shift cash drops | **Partial** (`ReturnInvoice` is full-invoice only) | **Should** | Allow line-level return quantities in `ReturnInvoice` and add `CashDrop` (`cashbox_entries` type `drop`) in `Pos`. Effort: **M** |

## 5. Sport & Operations Oversight

| Concept | Verdict | Importance | Design Sketch & Effort |
|---|---|---|---|
| Match reports (scorers, cards, minutes) & player/team stats | **Partial** (`fixtures` has `our_score`/`opponent_score` only) | **Should** | Add `fixture_player_events` (`goal`, `assist`, `yellow_card`, `red_card`, `minutes`) on `/lineup` or `/schedule`. Effort: **M** |
| Injury records with history & fitness test results | **Partial** (`players.injured_until` single date only) | **Should** | Add `player_injuries` log (`started_on`, `expected_return_on`, `cleared_at`, `notes`) + `fitness_tests`. Effort: **S** |
| Reports Hub & Global Search | **Partial** (per-module exports only; no global search) | **Should** | Add `/reports` hub (dues ageing, coach workload, pitch utilisation, inventory valuation) + `/search` across players, guardians, invoices, complaints. Effort: **M** |
| Internal staff alerts & Coach data scoping | **Partial** (`Dashboard` badges exist; coaches see all teams) | **Must** | Scope `Schedule`, `Attendance`, `Lineup` queries to `$user->coach->teams` when `$user->coach` is linked and `!$user->is_owner`. Effort: **M** |
| Academy Profile (logo, address, receipt header/footer) & Trash/Restore | **Missing** | **Must** | Add `academy_profile` settings keys + `/settings` card; add Trash/Restore tab for soft-deleted `Coach`, `Team`, `Pitch`, `NewsPost`, `Trip`. Effort: **S** |
