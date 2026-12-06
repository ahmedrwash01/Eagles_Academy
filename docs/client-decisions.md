# Client Decisions Requiring Confirmation

| # | Behaviour | Current Implementation | Where to Change | Status |
|---|---|---|---|---|
| 1 | Active player counts | Excludes `suspended` and `frozen` (`PlayerStatus::Active` only) | `Players\Queries\PlayerCounts`, `PlayerSummary` | Pending client confirmation |
| 2 | Attendance rate definition | Excused absences count as absent (`present / total`) | `Attendance\Support\AttendanceRules` | Pending client confirmation |
| 3 | Consumed private sessions | Sessions whose `ends_at <= now()` and `cancelled_at IS NULL` | `PrivateBookings\Support\BookingRules` | Pending client confirmation |
| 4 | Sibling discount rule | Earliest activated active sibling pays full price; subsequent siblings get `sibling_discount_percent` | `Billing\Services\SiblingDiscount` | Pending client confirmation |
| 5 | First subscription period | Starts at payment confirmation date at full plan price | `Billing\Support\BillingCalendar` | Pending client confirmation |
| 6 | Subscription freezes | Start immediately when created, up to `freeze_max_days` and `freezes_per_season` | `Billing\Actions\FreezeSubscription` | Pending client confirmation |
| 7 | POS returns | Invoice-level full reversal requiring owner approval for non-owners | `Pos\Actions\ReturnInvoice` | Pending client confirmation |
| 8 | Registration invoices | Not returnable through POS | `Pos\Http\Controllers\ReturnController` | Pending client confirmation |
| 9 | Manual POS discounts | Require a written reason | `Pos\Http\Requests\CheckoutRequest` | Pending client confirmation |
| 10 | Cash expenses | Cannot exceed current branch cashbox balance | `Finance\Actions\RecordExpense` | Pending client confirmation |
| 11 | Banner ad revenue | Recorded in finance only when ad payment is explicitly recorded | `Banners\Actions\RecordBannerAdPayment` | Pending client confirmation |
| 12 | Trips & POS | Trips are sold through POS; trips with paid registrations cannot be cancelled | `Trips\Actions\CancelTrip` | Pending client confirmation |
| 13 | Tournament standings | Entered manually and synced for academy team rows | `Tournaments\Actions\SyncAcademyStandings` | Pending client confirmation |
| 14 | Competition transfers | Tracked as competition-scoped player transfer records | `Tournaments\Actions\RecordCompetitionTransfer` | Pending client confirmation |
| 15 | Permission templates | 4 presets: Reception (7), Accountant (4), Content Manager (4), Coach (3) | `Access\Enums\PermissionTemplate` | Pending client confirmation |
| 16 | Payment method toggles | Apply to `PaymentSource::App` payments only; manual/POS payments stay available | `Billing\Actions\RecordPayment` | Pending client confirmation |
| 17 | Coach lineup publishing | Controlled by `SettingKey::CoachCanPublishLineup` (default off: draft only) | `Lineup\Actions\SaveLineup` | Pending client confirmation |
| 18 | Proposal-only designs | `Complaints`, `Trips`, `Forum`, `Tournaments`, and Academy Pages editors beyond Training Programs are implemented from design proposals | Respective module folders | Pending client confirmation |
