# Privacy & Personal Data Inventory

## Personal Data Fields & Storage

| Data Category | Table / Disk | Fields | Who Can Read |
|---|---|---|---|
| Staff accounts | `users` | `name`, `username`, `phone`, `job_title`, `password` (hashed) | `page:users` (`UserPolicyService` branch/owner rules) |
| Guardians | `guardians` | `name`, `phone`, `address`, `locale` | `page:players`, `page:subscriptions`, `page:private-bookings` |
| Players (minors) | `players` | `name`, `birth_date`, `kit_size`, `health_certificate_path` | `page:players` (branch-scoped) |
| Health certificates | `local` private disk (`storage/app/private`) | Uploaded image/PDF files | Authorized stream route only (`nosniff`, `Content-Disposition`) |
| Coaches | `coaches` | `name`, `phone`, `title_ar`, `title_en` | `page:coaches` (branch-scoped) |
| Device tokens | `device_tokens` | `owner_type`, `owner_id`, `token`, `platform` | `Notifications` push dispatch only |
| Activity entries | `activity_entries` | `user_id`, `action`, `params` (display names/amounts/refs) | `page:users` (`UserPolicyService` branch/owner rules) |

## Retention, Exports & Deletion Handling

- **Retention**: `activity_entries` are pruned monthly by `activity:prune` according to `SettingKey::ActivityRetentionMonths` (default 12 months).
- **Exports**: All `.xlsx` exports (`Players`, `Attendance`, `Finance`, `Trips`) require `auth` + `page:<key>` middleware and enforce `BranchScope`.
- **Correction & Deletion Requests**:
  1. Verify the guardian/staff requester's identity offline at the branch.
  2. For corrections, update the `Guardian`, `Player`, `Coach`, or `User` record via the dashboard.
  3. For deletion/erasure requests, soft-delete or anonymize personal fields (`name`, `phone`, `address`, `health_certificate_path` file removal, `device_tokens` deletion) while retaining anonymized financial/ledger rows (`payments`, `pos_invoices`, `cashbox_entries`) required for accounting.

*Legal Note: Specific retention periods, minor-consent wording, and erasure obligations must be confirmed with the client's legal counsel under the applicable Egyptian Personal Data Protection Law (Law No. 151 of 2020).*
