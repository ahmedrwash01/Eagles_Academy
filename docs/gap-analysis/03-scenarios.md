# 03 — End-to-End Academy Scenarios

Each scenario is traced against the actual code (`Actions`, `Queries`, `Controllers`, `Routes`).

| # | Scenario | What Works Today | Gaps, Silent Defects & Missing Screens |
|---|---|---|---|
| 1 | Family enrolls 2 children, pays cash; 1 activated, 1 rejected then re-applies | `ActivatePlayer` / `RejectPlayer` work on `/` and `/players`. | No app registration endpoint yet. Re-applying after `rejected` has no `ReopenPlayer` action; staff must create a duplicate `Player` row (`G-014`). |
| 2 | Sibling discount when older sibling leaves | `SiblingDiscount` checks active siblings ordered by `activated_at`. | If the earliest activated sibling is suspended/leaves, the next sibling silently becomes full-price on renewal without notice (`G-015`). |
| 3 | Player changes team, branch, or age group | `RecordPlayerTransfer` handles team/branch changes and logs `player_transfers`. | Cross-branch transfer does not cancel/warn on open team-specific `AttendanceSheet` or `FixtureLineupPlayer` rows (`G-016`). |
| 4 | Player freezes, returns early, or leaves & asks for refund | `FreezeSubscription` / `UnfreezeSubscription` / `EndFreezes` work. | No `withdrawn` state (only `suspended`). No non-POS subscription refund or partial refund workflow (`G-017`). |
| 5 | Guardian changes phone or two guardian records are the same person | `Guardian` is created/linked in `CreatePlayer`. | No Guardian edit screen or duplicate-guardian merge tool (`G-007`). |
| 6 | Wrong player or wrong amount recorded on payment | POS invoices can be full-returned (`ReturnInvoice`). | Direct `payments` (outside POS) have no void/refund/reassignment UI (`G-017`). |
| 7 | Coach is absent or leaves the academy | `UpdateCoach` toggles `is_on_leave`; `RemoveCoach` soft-deletes. | No substitute-coach assignment on a single `TrainingSession` without permanently editing the session/team (`G-018`). |
| 8 | Pitch closed for maintenance, holiday, or Ramadan hours | `CancelSession` / `CancelFixture` cancel one entry at a time. | No closure calendar or bulk-cancel/bulk-shift tool with parent notifications (`G-019`). |
| 9 | Season ends and age groups roll over | `SeasonStartMonth` exists; `Team` has `age_min`/`age_max`. | No `Season` entity, bulk age-group promotion, or end-of-season freeze-counter reset (`G-020`). |
| 10 | Trial player attends before registering | None. | No Lead/Inquiry or Trial Session concept; `AttendanceRecord` requires a `Player` (`G-021`). |
| 11 | Prospect asks about programs and is never followed up | None. | No CRM/Lead pipeline or follow-up reminder (`G-021`). |
| 12 | Parent disputes a charge | `Complaints` records complaints and replies. | No link between `Complaint` and `Payment` / `PosInvoice` or dispute resolution workflow. |
| 13 | Payment made by bank transfer | `PaymentMethod::BankTransfer` exists in enum. | Disabled for `App` (`EnabledPaymentMethods` returns `null`); no bank-transfer proof upload/verification queue (`G-022`). |
| 14 | Late player is suspended and pays | `ReactivatePlayer` reactivates; POS settles dues. | `PendingPaymentSaleHandler` activates `pending` players, but `suspended` players paying overdue renewals must be manually reactivated (`G-023`). |
| 15 | Private package partly used and coach changes | `ChangeBookingCoach` updates future sessions and checks conflicts. | Cannot split/reassign coach for a single date without changing the whole booking's future coach. |
| 16 | Month is closed and an old expense is edited | `UpdateExpense` / `DeleteExpense` edit/delete any expense. | No period locking, and editing/deleting a cash expense does not append a compensating `cashbox_entries` row (`G-010`). |
| 17 | Stock is counted and does not match | `AddStock` adds positive stock; `StockLevel` tracks quantities. | No stock-take/adjustment Action with shrinkage/damage reason (`G-024`). |
| 18 | Cashier leaves mid-shift | `OpenShift` / `CloseShift` enforce one open shift per branch. | No mid-shift cash drop or shift handover; any POS user in the branch shares the single open shift (`G-025`). |
| 19 | Staff member leaves the company | `SuspendUser` sets `is_active=false` and deletes `sessions`. | Works cleanly via `InvalidateUserSessions` and `EnsureUserIsActive`. |
| 20 | Academy migrates from spreadsheets | Manual `CreatePlayer` one by one. | No CSV/XLSX bulk player & guardian import tool (`G-026`). |
| 21 | Health certificate or document expires | `players.health_certificate_expires_on` column exists. | No expiry alert/cron, and only 1 document type (health certificate) is supported (`G-027`). |
| 22 | Player is injured for three weeks | `SetPlayerInjury` sets `injured_until` and excludes from lineup. | No injury log/history (only a single date overwritten each time) and no attendance exemption status (`G-028`). |
| 23 | Match is played; results, scorers, cards must be stored | `RecordFixtureResult` stores `our_score` and `opponent_score`. | No scorers, assists, yellow/red cards, or minutes played (`G-029`). |
