# 04 — State Machines & Cross-Module Impact Matrix

## 1. Core Entity State Machines

```mermaid
stateDiagram-v2
  [*] --> Pending : CreatePlayer
  Pending --> Active : ActivatePlayer
  Pending --> Rejected : RejectPlayer
  Active --> Suspended : SuspendPlayer / SuspendOverdueAccounts
  Suspended --> Active : ReactivatePlayer
```

```mermaid
stateDiagram-v2
  [*] --> Pending : CreateSubscription
  Pending --> Paid : ConfirmPayment
  Paid --> Frozen : FreezeSubscription
  Frozen --> Paid : UnfreezeSubscription / EndDueFreezes
  Paid --> Cancelled : PosReturn (SubscriptionPlanSaleHandler)
```

```mermaid
stateDiagram-v2
  [*] --> Pending : RecordPayment
  Pending --> Confirmed : ConfirmPayment
  Pending --> Expired : ExpirePendingPayments
  Confirmed --> Refunded : ReturnInvoice (POS only)
```

```mermaid
stateDiagram-v2
  [*] --> Draft : SaveNews / SaveTrip / SaveForumEvent
  Draft --> Scheduled : Save with future date
  Scheduled --> Published : PublishDue / OpenDue
  Published --> Draft : Unpublish
  Published --> Cancelled : CancelTrip / CancelForumEvent
```

- **State Transition Enforcement**: Enforced inside per-action classes (`ActivatePlayer`, `ConfirmPayment`, `ConfirmPrivateBooking`, `ReturnInvoice`, `CloseShift`) rather than a single state-machine class per aggregate.
- **Missing Transitions**:
  - `Player`: `Rejected -> Pending` (re-apply), `Active -> Withdrawn / Graduated`.
  - `Payment`: `Confirmed -> Refunded` outside POS.
  - `Guardian` & `User`: `User` has `Active <-> Suspended`; `Guardian` has no status column.

## 2. Cross-Module Impact Matrix

| Trigger Event / Change | What the Code Does Today (Verified) | What It Should Do |
|---|---|---|
| **Player suspended** | Sets `players.status = suspended`, dispatches `PlayerSuspended`. | Also cancel future `PrivateBooking` unscheduled/pending sessions or alert coach; exclude from `Lineup` eligibility (already excluded). |
| **Player frozen** | Creates `subscription_freezes`, updates subscription status, dispatches `SubscriptionFrozen`. | Exclude frozen players from `Attendance` absence reminders during freeze window. |
| **Player rejected** | Sets `players.status = rejected` + `rejected_reason`. | Refund or void any linked pending/confirmed registration payment (`G-017`). |
| **Player transferred (branch)** | Updates `players.branch_id` and `team_id`, writes `player_transfers`. | Remove from old team's draft `FixtureLineupPlayer` and warn on active `PrivateBooking`s (`G-016`). |
| **Subscription cancelled / refunded** | `SubscriptionPlanSaleHandler::reverse()` sets `status = cancelled`. | Re-evaluate `SiblingDiscount` for remaining active siblings (`G-015`). |
| **Session / Fixture cancelled** | Sets `cancelled_at`; excluded from `Attendance` & `TodaySessions`. | Dispatch parent/coach notification (`ScheduleEntryCancelled` currently has no listener, `G-004`). |
| **Coach on leave / removed** | `is_on_leave = true` / soft-deleted; blocks new `PrivateBooking` assignment. | Flag existing upcoming sessions & `PrivateBooking`s needing a substitute coach (`G-018`). |
| **Team deleted** | `DeleteTeam` blocks if players, future sessions, or fixtures exist. | Safe today; archive/restore UI missing (`G-008`). |
| **Branch deactivated** | `ToggleBranch` blocks only if it is the last active branch. | Warn/block if active players, open POS shifts, or future sessions remain (`G-011`). |
| **Price changed (`UpdateOfferPrices`)** | Updates `subscription_plans` / `private_packages` price and logs `offer_price_changes`. | Existing unpaid/pending invoices keep their snapshot; future renewals use new price (safe). |
| **Setting changed (`SettingsUpdated`)** | Updates `settings`, syncs `subscription_due`/`absence` rules, logs activity. | Audit-log exact old->new values for critical financial/security settings. |
