# Data Model & Invariants

## Core Domain ERDs

```mermaid
erDiagram
  branches ||--o{ users : scopes
  branches ||--o{ teams : owns
  branches ||--o{ players : owns
  branches ||--o{ coaches : owns
  coaches ||--o{ teams : leads
  guardians ||--o{ players : has
  teams ||--o{ players : contains
  users ||--o{ user_page_access : grants
  users ||--o{ activity_entries : logs
```

```mermaid
erDiagram
  players ||--o{ subscriptions : holds
  subscription_plans ||--o{ subscriptions : defines
  subscriptions ||--o{ subscription_freezes : pauses
  players ||--o{ payments : pays
  pos_shifts ||--o{ pos_invoices : records
  pos_invoices ||--o{ pos_invoice_lines : contains
  pos_shifts ||--o{ cashbox_entries : posts
  expense_categories ||--o{ expenses : categorizes
```

```mermaid
erDiagram
  teams ||--o{ training_sessions : schedules
  teams ||--o{ fixtures : plays
  pitches ||--o{ training_sessions : hosts
  pitches ||--o{ fixtures : hosts
  fixtures ||--o{ fixture_lineup_players : assigns
  training_sessions ||--o{ attendance_sheets : tracks
  attendance_sheets ||--o{ attendance_records : records
  players ||--o{ ratings : receives
  ratings ||--o{ rating_scores : scores
```

## Conventions & Policies

- **Money**: Stored as `decimal(12,2)` (string-cast in Eloquent). Pro-rata invoice discount allocation uses integer minor-unit (piastre/cent) arithmetic (`DiscountAllocator`) with remainder assigned to the last line; display uses `Format::money()`.
- **Time**: `Africa/Cairo` timezone (`now()`, `today()`, `CarbonImmutable`); see [time-handling.md](time-handling.md).
- **Append-Only Cashbox (`cashbox_entries`)**: Cash sales, POS cash returns, shift close differences, and cash expenses append signed entries; historical entries are never mutated or deleted.
- **Soft-Delete & Archive**: `Coach`, `Team`, `Player`, `Pitch`, `NewsPost`, `Trip`, `ForumEvent`, `Banner` use soft deletes or `archived_at` (`RatingCriterion`, `ComplaintCategory`, `InventoryProduct`) to preserve historical financial/attendance/rating integrity.
- **Branch Scoping (Content & Banners)**: `news_posts.branch_id` and `banners.branch_id` are nullable (`null` = academy-wide); non-owners are scoped to academy-wide + their own branch and cannot modify/delete academy-wide or other-branch items.
- **Key Unique Constraints**:
  - `users.username` (unique)
  - `user_page_access(user_id, page)`
  - `players(team_id, jersey_number)` (when assigned)
  - `pos_invoices(branch_id, number)`
  - `complaints.reference`
  - `ratings(player_id, month, year)`
  - `attendance_sheets(entry_type, entry_id)`
