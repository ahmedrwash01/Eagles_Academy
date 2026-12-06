# 06 — Information Architecture Proposal

## Guiding Principle

Keep the current **16 `PageKey` sidebar items** stable to avoid navigation overload. Host new operational capabilities as **tabs or detail screens** inside existing modules, adding only **one** new top-level hub (`reports`) if justified by cross-module analytics.

## Placement of New & Orphan Capabilities

| Capability | Recommended Location | New `PageKey`? | Permission / Template Impact |
|---|---|---|---|
| Guardian list, edit & merge | `/players/guardians` (tab on `Players`) | No (`PageKey::Players`) | Reception, Owner |
| Player documents, medical notes, injury log | Tabs/sections on `/players/{player}` | No (`PageKey::Players`) | Medical notes gated by separate flag/owner |
| Bulk spreadsheet import & Leads/Trials | `/players/import`, `/players/leads` (tabs on `Players`) | No (`PageKey::Players`) | Reception, Owner |
| Facility closures & recurring templates | Tabs/modals on `/schedule` | No (`PageKey::Schedule`) | Owner, Reception |
| Match events (scorers, cards, minutes) | Post-match modal/tab on `/schedule` or `/lineup` | No (`PageKey::Lineup`) | Coach, Owner |
| Unified payment receipt & non-POS refunds | `/subscriptions/payments/{payment}/receipt` & action | No (`PageKey::Subscriptions`) | Accountant, Reception |
| Stock adjustments & purchases | Tabs on `/pos` (Inventory sub-navigation) | No (`PageKey::Pos`) | Accountant, Owner |
| Period closing & cashbox-to-bank transfers | Tabs/cards on `/finance` | No (`PageKey::Finance`) | Accountant, Owner |
| Reports Hub (ageing, workload, pitch usage, stock valuation) | `/reports` (new `PageKey::Reports` in `Finance` or `Management` group) | **Yes** (`reports`) | Owner, Accountant |
| Academy Profile (logo, receipt header/footer), Missing Settings, Trash/Restore | Tabs on `/settings` | No (`PageKey::Settings`) | Owner |
| Global Search | Topbar search bar (`GET /search`) | No (`auth`, filtered by user's `PageKey`s) | All authenticated staff |

## Updated Permission Templates

- **Reception (`reception`)**: Retains 7 pages (`home`, `players`, `schedule`, `private-bookings`, `subscriptions`, `pos`, `content`) + gains guardian/lead tabs under `players`.
- **Accountant (`accountant`)**: Gains `PageKey::Reports` (5 pages total).
- **Content Manager (`content_manager`)**: Unchanged (4 pages).
- **Coach (`coach`)**: Retains 3 pages (`schedule`, `attendance`, `lineup`), but with **team-scoped data filtering** (`G-013`) so coaches only view/edit their own assigned teams.
