# Eagles Academy — Gap Analysis Executive Summary

> Analysis-only review of the implemented 10-feature codebase (`app/Modules/*`), evaluated against real-world sports-academy operations. No code, migrations, views, or tests were modified.

## Counts by Kind & Severity

- **Bugs (`B-001`)**: `1` (Medium: `RecordFixtureResult` does not auto-trigger `SyncAcademyStandings`).
- **Findings (`G-001` .. `G-029`)**: `29` total:
  - **By Kind**: `2` data-integrity risks (`G-010`, `G-011`), `2` logic defects (`G-012`, `G-013`), `14` missing core capabilities, `8` operational improvements, `3` nice-to-have.
  - **By Severity**: `6` High, `17` Medium, `6` Low.

## Top 15 Findings

| ID | Area | Kind | Severity | Summary | Effort |
|---|---|---|---|---|---|
| `G-010` | Finance / Cashbox | Data-integrity risk | High | `UpdateExpense`/`DeleteExpense` mutate `expenses` without compensating `cashbox_entries` (Fixed: `ExpenseReversal` inside `withinBranchLock`) | S |
| `G-011` | Settings / Branches | Data-integrity risk | High | `ToggleBranch` deactivates a branch without checking active players, open shifts, or sessions (Fixed in Wave 0) | S |
| `G-013` | Access / Coaches | Logic defect | High | Coach-linked users see all branch teams on Schedule, Attendance, and Lineup | M |
| `G-017` | Billing / Payments | Missing core capability | High | No refund, void, or credit-balance workflow for non-POS payments | M |
| `G-007` | Players / Guardians | Missing core capability | High | No Guardian edit, merge, secondary contact, or authorised pick-up UI | M |
| `G-026` | Players / Onboarding | Missing core capability | High | No bulk spreadsheet (CSV/XLSX) player & guardian import | M |
| `G-012` | Content / Banners | Logic defect | Medium | `NewsPost` and `Banner` lack `BelongsToBranch`, exposing academy-wide edits to branch staff (Fixed in Wave 0) | S |
| `G-019` | Training / Pitches | Missing core capability | Medium | No facility closure calendar (holidays, maintenance, Ramadan) or bulk cancel | M |
| `G-004` | Training / Notifications | Missing operational | Medium | `ScheduleEntryCancelled` / `Rescheduled` events have no notification consumers | S |
| `G-027` | Players / Compliance | Missing core capability | Medium | Only 1 document type (`health_certificate_path`) with no expiry alerts | M |
| `G-014` | Players / Lifecycle | Missing core capability | Medium | No `ReopenPlayer` (`Rejected -> Pending`) or `Withdrawn`/`Graduated` states | S |
| `G-015` | Billing / Discounts | Missing operational | Medium | Sibling discount silently shifts on departure with no re-evaluation notice | S |
| `G-020` | Academy / Seasons | Missing core capability | Medium | No `Season` entity, age-group rollover wizard, or freeze-counter reset | M |
| `G-024` | Inventory / Finance | Missing operational | Medium | No stock-take adjustment Action with reason or purchase-to-expense link | M |
| `B-001` | Training / Tournaments | Bug | Medium | Saving match result (`RecordFixtureResult`) does not auto-sync `SyncAcademyStandings` (Fixed in Wave 0) | S |

## Recommended Wave Order

1. **Wave 0**: Defects & Data-Safety (`B-001`, `G-010`, `G-011`, `G-012`, missing `/settings` keys)
2. **Wave 1**: Foundations (Guardians, Documents & Medical, Bulk Import, Academy Profile, Unified Receipts, Trash/Restore)
3. **Wave 2**: Money & Ledger Completeness (Non-POS Refunds, Subscription Adjustments, Period Locking, Bank Transfers, Stock Adjustments)
4. **Wave 3**: Scheduling & Sport Completeness (Closures, Templates, Substitute Coach, Match Events, Injury Log)
5. **Wave 4**: Enrolment, Growth & Seasons (Leads/Trials, Waitlists, Season Rollover, Auto-Reactivation)
6. **Wave 5**: Oversight (Reports Hub, Global Search, Coach Data Scoping, Internal Staff Alerts)

## Detailed Documents

- [01-inventory.md](01-inventory.md) — Entity lifecycle matrix, routes, events, settings, commands, registries
- [02-orphans.md](02-orphans.md) — Unconsumed events, UI-less Actions, missing settings, rule bypasses, `B-001`
- [03-scenarios.md](03-scenarios.md) — 23 end-to-end academy scenarios traced through the codebase
- [04-state-machines.md](04-state-machines.md) — Mermaid state diagrams & cross-module impact matrix
- [05-missing-concepts.md](05-missing-concepts.md) — Hypothesis verification & design sketches
- [06-ia-proposal.md](06-ia-proposal.md) — Sidebar & permission template proposal
- [07-waves.md](07-waves.md) — Phased implementation waves
- [08-open-questions.md](08-open-questions.md) — 12 product-owner decisions with recommended defaults
