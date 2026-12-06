# 06 — Statistics: how every number is calculated

General rules:

- All periods are in **Africa/Cairo** time. "This month" = 1st 00:00 → now. "This year" = 1 January → now.
- **Season** = 1 September → 31 August (setting).
- All money numbers come from **`ledger_entries`** (one row per money movement). Never sum invoices and payments separately, or the same money is counted twice.
- Income = `direction = in` minus refunds (refunds are `out` rows of source `refund`, subtracted from income, not counted as expenses).
- Percent changes compare with the **same number of days** of the previous period (1–12 Nov vs 1–12 Oct), so a half month isn't compared with a full one.
- Numbers on a card are only returned if the user has the permission of the page they link to (e.g. no `finance` → no money cards on Overview).

## Overview

| Card / block | Formula |
|---|---|
| Active players | players with `account_status = active` (not frozen counts as active). Note: "+N this month" = activations this month |
| Awaiting activation | players `inactive` with a registration not rejected |
| Income (month) | Σ ledger `in` this month − refunds this month |
| Expenses (month) | Σ ledger `out` of source `expense` (+ shift shortages) this month |
| Net profit | income − expenses. Note: % change vs previous period |
| 6-month chart | Per calendar month: income, expenses, net (in thousands for labels) |
| Today's sessions | Sessions today ordered by time. Tag: `running` (start ≤ now < end), `next` (first after now), `upcoming` |
| Pending registrations | Latest 5 awaiting activation: name, age, parent phone, certificate link, payment state (`paid online` / `cash pending` / `not paid`) |
| Late subscriptions | Latest 5 periods `late`: days late = today − due_date, amount. Link shows total count |
| Kit not received | Active players with at least one included kit item not received; also list the sizes most needed |
| Next match | Next `match` session + lineup state (`not started` / `draft by coach X` / `published`) |
| New complaints | Count `new` + age of the newest |

## Players

| Item | Formula |
|---|---|
| Header | total registered (not rejected) · active · awaiting activation |
| Tab counts | All · Active · Awaiting activation · Late payment (`late` periods or never paid) · Kit not received |
| Row "subscription" | `paid · monthly/quarterly` / `late` / `not paid` / `cash · pending confirmation` / `frozen until …` |

## Player profile

| Item | Formula |
|---|---|
| Attendance % | present / (present + absent + excused) this season |
| Sessions this season | count present this season (also `stats.sessions` in the app) |
| Last evaluation | overall of the latest evaluation (also `stats.last_rating`) |
| Total paid | Σ paid payments of this player − refunds |
| Skills bars | latest evaluation scores per criterion |

## Coaches & teams

| Item | Formula |
|---|---|
| Header | coaches count · teams count · sessions this week (Sat–Fri) |
| Coach card: players | active players in the coach's teams + active private packages |
| Coach card: sessions / week | sessions of the coach this week |
| Coach card: evaluations due | players of the coach without an evaluation this month |
| Team row: players | active players of the team |

## Schedule & pitches

| Item | Formula |
|---|---|
| Pitch occupancy % | booked minutes this week ÷ available minutes this week (opening hours setting, e.g. 15:00–22:00, × 7 days) |

## Private bookings

| Card | Formula |
|---|---|
| Bookings needing a coach | bookings `awaiting_coach` (+ time since the newest) |
| Private sessions this week | private sessions this week, split inside / outside |
| Sessions left in packages | Σ (total − used) of active packages; number of active packages |
| Private income (month) | ledger `in`, category private training, this month |
| Package progress | used / total (used = sessions done or present) |

## Attendance & evaluations

| Card | Formula |
|---|---|
| Attendance rate (month) | present ÷ (present + absent + excused) for sessions this month that are marked |
| Absences (month) | absent + excused, split "with notice" (excused) / "without" |
| Sessions not recorded | sessions ended > 2 h ago without attendance |
| Evaluations | players evaluated this month / active players; "N due before day 28" |
| Coach progress | per coach: evaluated / players to evaluate |
| Player row average | average of the criteria scores, one decimal |

## Subscriptions & activation

| Card | Formula |
|---|---|
| Paid this month | active players whose period covering today is `paid` / active players |
| Late | count of `late` periods (distinct players) and Σ amount due |
| Awaiting confirmation | payments `pending` (cash, Fawry, InstaPay) + paid-but-not-activated |
| Frozen | players with an active freeze (reasons) |
| Subscription income (month) | ledger `in` of category subscriptions this month |

## POS — shift

| Card | Formula |
|---|---|
| Opening | shift.opening_cash |
| Cash | Σ cash invoice totals in the shift (count of invoices) |
| Electronic | Σ card + wallet + instapay invoice totals |
| Refunds | Σ refunds in the shift |
| Expected in drawer | opening + cash − cash refunds |
| Shortage/surplus | counted − expected (on close) |
| Header chip | open shift: cashier, opened at, invoice count, Σ totals |
| Stock alert | size qty = 0 → "size sold out"; ≤ threshold (default 2) → "low stock" |

## Income & expenses

| Item | Formula |
|---|---|
| Income / Expenses / Net / Margin | as Overview; margin = net ÷ income |
| Cash in safe | last safe count + cash in − cash out since then (cash sales, cash expenses paid from the safe, shift differences) |
| Income by source | ledger `in` grouped by source: subscriptions, private training, trips, kit & gear sales, banners & ads (+ any other) |
| Expenses by category | ledger `out` (expenses) grouped by the **user-created categories**; categories with 0 hidden from the chart |
| Movements table | all ledger rows, filter in/out |

## Content

| Item | Formula |
|---|---|
| News views | app opens of the news details (count once per user) |
| Trip "N registered of M" | paid bookings / capacity; seats left = capacity − paid |
| Complaints badge | count `new` |

## Banners

| Item | Formula |
|---|---|
| Views | Σ banner_stats.views (one per user per day) |
| Clicks | Σ clicks |
| CTR (optional) | clicks ÷ views |

## Notifications

| Item | Formula |
|---|---|
| Recipients estimate | distinct users matching the audience who have the app (a device or a recent login) |
| Read % | recipients who opened the notification list after it arrived (`read_at` set) ÷ recipients |

## Numbers inside the mobile app

| Where | Formula |
|---|---|
| Home → attendance this month | `attended` = present this month, `total` = present + absent this month |
| Attendance page | per month: present, absent, upcoming (sessions not yet marked/past), one record per day |
| Profile stats | see Player profile |
| Evaluation | overall, previous, trend (last 4–6 months) |
| Subscription "due in N days / overdue" | computed by the app from `due_date` |
| Trips | `seats_left` |
| Tournaments | rank, points, played per competition; results |
