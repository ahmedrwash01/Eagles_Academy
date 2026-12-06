# 08 — Open Questions for Product Owner / Client

1. **Rejected player re-application (`G-014`)**: Should rejected players be reopened in-place (`Rejected -> Pending`) or re-registered as a new record? *Recommended default*: Reopen in-place via `ReopenPlayer` to preserve history.
2. **Sibling discount on departure (`G-015`)**: When the oldest/first-activated sibling leaves, should the second sibling keep the discount until renewal or lose it immediately? *Recommended default*: Re-evaluate at next renewal only.
3. **Auto-reactivate suspended players on payment (`G-023`)**: When a `suspended` player pays all overdue renewals at POS or online, should they auto-reactivate? *Recommended default*: Yes, if health certificate is valid.
4. **Non-POS payment refunds (`G-017`)**: Should owners be able to refund/void direct subscription payments, or only convert to player credit? *Recommended default*: Support both owner-only refund (with cashbox entry) and credit balance.
5. **Expense edit/delete after month close (`G-010`)**: Should closed accounting months be strictly immutable (requiring an adjusting entry) or editable by owners? *Recommended default*: Lock closed months (`accounting_periods.closed_at`).
6. **News & Banners branch scoping (`G-012`)**: Are News and Banners strictly academy-wide (owner/content-manager only) or per-branch? *Recommended default*: Support optional `branch_id` (`null` = all branches).
7. **Coach data visibility (`G-013`)**: Should a coach-linked user see only their own teams on Schedule, Attendance, and Lineup? *Recommended default*: Yes, scope to `$user->coach->teams`.
8. **Bank transfer verification (`G-022`)**: Will guardians upload bank transfer receipts in the app for manual confirmation? *Recommended default*: Yes, reuse `PaymentStatus::Pending` + receipt upload queue.
9. **Medical notes visibility**: Who should read `player_medical_profiles` (Owner + Coach of player's team, or Owner + Reception)? *Recommended default*: Owner + assigned team Coach only.
10. **Mid-shift POS handover (`G-025`)**: Do cashiers work overlapping shifts or strictly one cashier per branch register at a time? *Recommended default*: Keep one open shift per branch, add mid-shift cash drops.
11. **Trial sessions (`G-021`)**: Can prospects attend a free trial session before registration, and how many trials are allowed? *Recommended default*: Allow 1–2 trial sessions linked to a `Lead` record.
12. **Season rollover (`G-020`)**: Should age-group team promotions happen automatically on `SeasonStartMonth` or via an owner-triggered wizard? *Recommended default*: Owner-triggered rollover wizard with preview.
