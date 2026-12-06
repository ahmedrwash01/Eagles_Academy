# 05 — Business Rules

Rules the backend must enforce. The dashboard and the app only display the result. Every number below (days, percentages) is a **setting**, editable from the dashboard. The values shown are the defaults.

## 1. Accounts & activation

1. A registration from the app creates a parent (or links to the existing parent by phone), a player with `account_status = inactive`, and a pending health certificate.
2. An `inactive` or `suspended` account can sign in, but the API/app restricts them to `/auth/me`, `/app/config`, `/academy/*` public content, `/subscriptions`, and `/payments*` (blocking schedule, evaluations, and trip bookings until `active`).
   - A player's own app login (`role = player`) is optional and toggled/reset from **Dashboard → Player profile** (`can_login`, `player_phone`, password).
3. **Activation:**
   - Instant online gateway payment (`card`/`wallet`, if enabled) of a subscription, when **auto-activate** is on → the account turns `active` immediately (`account_activated: true` in the payment response).
   - Manual transfer (`instapay`/`wallet`/`bank_transfer` with proof upload), auto-activate off, or Fawry/cash payment → the payment is `pending`. Reception reviews the proof / confirms it in the dashboard (Subscriptions → "Confirm") → `active`.
   - If **health certificate required** is on, activation also needs the certificate `approved`. Until then: "paid, waiting for certificate review".
4. On activation: send the "account activated" notification, put the player in a team (or flag "team not assigned" on Players), and create the kit items included in the subscription as "not received".
5. A parent with several players has **one login**, and each player has their own account status. Activation is per player.
6. Rejecting a registration: the player is marked rejected with a reason, the parent is notified, and a paid amount is refunded manually.

## 2. Subscriptions

**Plans:** `monthly` (1 month) and `quarterly` (3 months, priced lower; the saving the app shows = 3 × monthly − quarterly).

**Due dates** (setting `due_mode`):

- `fixed_day` (default, day **15**): every period runs from the 15th to the 14th of the next month (or of 3 months later).
- `from_join_date`: periods start on the activation date.

**Periods:** the server creates the next `subscription_period` when the current one ends (daily job). The app's `subscription` object:

- `paid = true`: the current period is paid → `due_date` = start of the next period, `amount` = the next period's price.
- `paid = false`: `due_date` = the date the unpaid period started (it can be in the past = overdue).

**Late and suspension** (daily job, Cairo time):

- `due_date + grace_days (7)` passed and unpaid → period `late` → shows on Overview, Subscriptions → Late, Players → Late payment. Late reminder every 3 days.
- `due_date + auto_suspend_after_days (14)` passed → account `suspended` (reason "unpaid"). Paying the late period(s) re-activates it automatically.

**Paying ahead:** paying when already paid extends from the end of the last paid period (POS shows the period, e.g. "15 Dec → 14 Jan").

**Sibling discount** (10%): applies to subscription prices for the **second and each following** active player of the same parent (setting: second only / every additional). Applied automatically in the app prices (`subscription_offer`), in payments and in the POS. Not applied to private training, trips or kit.

**Freeze** (injury or travel): max **30 days**, **once per season**. During a freeze no period becomes due/late and the player is hidden from attendance. The frozen days are added to the due date. Ends automatically, or early from the dashboard.

**Price changes** apply to periods created after the change. Already-created unpaid periods keep their price.

## 3. Payments

- **Manual payment accounts & proof review (active flow):** The dashboard (**Settings → Payment accounts**) configures active manual transfer accounts (`instapay`, `wallet`, `bank_transfer`). The app reads them from `GET /app/config`, creates a `pending` payment via `POST /payments`, and uploads the transfer receipt via `POST /payments/{paymentId}/proof`. Reception reviews and confirms/rejects the proof in **Subscriptions → Payment proofs** (`PaymentProofController`).
  - **Duplicate pending payment guard:** Refuse (`422`) or return the existing `pending` payment if the player already has an unreviewed/pending payment for the same item/period (`subscription`, `trip`, or `privateTraining`), preventing double submissions.
  - **Trip capacity race-condition guard:** Manual trip payments do not reserve seats while `pending`. When reception confirms a trip payment/proof, wrap in `DB::transaction` with `lockForUpdate()` on the trip and re-check `seats_left > 0` (if full, block confirmation and prompt reception to refund).
- **Online gateway (optional Phase 2):** The app **never sends card data** to this backend. If enabled, for `card` and `wallet`, the backend creates the transaction at the gateway (e.g. Paymob) and returns a payment URL/key. The gateway's **webhook** (signature verified, idempotent by gateway reference) marks the payment `paid` or `failed`.
- `fawry` (optional Phase 2): create a Fawry reference → return `fawry_code`, status `pending`, valid 48 h. Fawry's callback marks it paid.
- The **server always prices** the item from its own data (plan price after discount, offer tier, trip price). A different `amount` from the app → `422`.
- Each paid payment:
  1. extends the subscription period, or creates the private booking (`awaiting_coach`), or confirms the trip seat;
  2. writes a `ledger_entries` income row;
  3. appears in the player's `history` in the app;
  4. sends the "receipt" notification.
- Refunds (from POS or Subscriptions) reverse all four steps and are logged.

## 4. POS (reception sales)

- A cashier must **open a shift** (opening cash) before selling. One open shift per cashier.
- Customer = a registered player (with dues) or a **walk-in** (kit and gear only).
- **Dues** shown for a player: unpaid/late subscription periods, unpaid trip bookings, kit included in the subscription but not handed over (handover only, no charge).
- Lines are priced by the server. Kit lines need a size, and stock is checked per size (`422` if out of stock).
- Discounts: `sibling` automatic on subscription lines. `manual` needs a user with the `refund` permission, or a manager's approval, plus a reason printed on the invoice.
- Cash: `received` ≥ total → change. Other methods: reference required.
- **"Kit handed over now"** marks the player's kit items as received (Player profile, `kit_received` in the app).
- Completing an invoice applies the same effects as an app payment (section 3), decreases stock, and prints/sends the receipt (number `INV-YYMM-NNNN`).
- **Held invoices** can be resumed or cancelled within the same shift.
- **Refunds:** manager approval, same method, stock returned, subscription period rolled back.
- **Closing a shift:** expected cash = opening + cash sales − cash refunds. The cashier enters the counted cash, the difference (shortage/surplus) is recorded and becomes a ledger row, and the shift report is produced.

## 5. Private training bookings

1. The parent pays for a package in the app (or at the POS) and gives preferred days/time (+ address for `outside`). → booking `awaiting_coach`, shown with a badge on **Private bookings**.
2. The admin picks a **coach**. The page shows each coach's availability against the preferred times (busy = an overlapping session of that coach).
3. The admin sets each session's date, time and pitch (inside) or place (outside). The server refuses overlaps with the coach's other sessions and the pitch's bookings (`422` naming the clash).
4. Confirming creates `type = private` sessions. They appear in the player's schedule and the coach's day, and the pitch is booked. The parent gets "your private sessions with Coach X are set".
5. Changing the coach applies to future sessions only. A cancelled session goes back to the package balance.
6. Package progress = sessions with attendance `present` (or completed) / total. The booking is `completed` when all are used.

## 6. Attendance

- The coach marks `present`/`absent` from the app, from 30 min before the start until the end of the day.
- After that, or for corrections, admins edit it on **Attendance & evaluations**. Admins can also mark `excused` (absence with notice). It counts as absent in the totals but shows "excused".
- Sessions not marked 2 hours after their end → "not recorded" + a reminder to the coach.
- A saved `absent` (by the coach or an admin) → absence notification to the parent (if on).
- Frozen or suspended players are not listed on rosters.

## 7. Evaluations

- Monthly cycle. Deadline day **28**. One evaluation per player per month, editable until the deadline.
- Criteria and their names are managed on the dashboard. The coach app receives them from `app/config`. Score 1–10 per criterion. `overall` = average, one decimal.
- Visible to the parent on save (setting), with the coach's note (setting). Notification "new evaluation".
- Missing evaluations after the deadline are flagged per coach on the dashboard.

## 8. Lineups

- The coach saves a draft or publishes from the app. The admin can do the same from the dashboard.
- If **"coach publishes himself"** is off, the coach's publish is stored as a draft "waiting for approval", and only the dashboard publishes it.
- Unavailable players (injury, suspension, unpaid/suspended account) are listed separately and can't be starters (`422`).
- Publishing notifies the team's players and parents.

## 9. Content

- News/trips/banners have `draft` / `scheduled` / `published` states. Scheduled items publish at `publish_at` (job every minute).
- Trips: `seats_left = capacity − paid bookings`. Full → bookings closed.
- Competitions: results entered on the dashboard feed the app's results, and the next match comes from the team's next `match` session.
- Complaint ticket = `NS-` + month-day + `-` + 4 random digits, unique. A reply notifies the parent with the ticket number.

## 10. Banners

- Shown when `active` and `starts_at ≤ now ≤ ends_at`, filtered by audience (`parents_players` · `everyone` incl. coaches · `inactive_accounts` only), in `sort_order`.
- Status on the dashboard: `live` / `scheduled` (start in the future) / `ended` / `off`.
- Views counted when served to the app (once per user per day), clicks via the click endpoint.
- `ad_price` > 0 → income row in "Banners & ads" on the date the banner starts.

## 11. Dashboard users & permissions

- Users are created only by the **owner** (or a user with the `users` page), with a username and password chosen or generated.
- Each user has a set of **page keys** (`03-dashboard-api.md`). Without a page key:
  - the page is hidden from their menu;
  - **every API endpoint of that page returns `403`** (enforced on the server, not only in the UI);
  - it isn't returned in search, and its numbers aren't shown on Overview cards (e.g. without `finance`, Overview hides income/expense cards).
- The owner always has all pages, can't be suspended, and can't lose permissions.
- `refund` is an extra right: refunds and manual discounts.
- A coach can also have a dashboard account (separate username) limited to e.g. schedule, attendance & evaluations and lineup.
- Suspending a user revokes their tokens immediately. All writes are in the audit log.

## 12. Settings that change behaviour

| Setting | Effect |
|---|---|
| Auto-activate after online payment | Section 1.3 |
| Health certificate required | Registration validation + activation condition |
| Payment methods on/off | Returned in `app/config`; a disabled method → `422` on `/payments` |
| Cash at academy | App shows "pay cash at the academy" option (pending until confirmed) |
| Subscription reminders | Section 2 + `07` |
| Absence notification | Section 6 |
| Coach publishes lineup | Section 8 |
| Min app version / maintenance | Returned in `app/config`; the app blocks old versions or shows the maintenance message |
