# 03 — Dashboard (Admin) API

> **Implementation note:** The Eagles Academy Admin Dashboard is currently implemented as a **Laravel Blade + Alpine.js web application (SSR)** covering all 17 pages, permission keys, and workflows below (including manual payment accounts & proof review). The `/api/v1/admin/*` JSON endpoints below are only needed if a separate SPA frontend is built in the future.

All paths are under `/admin` (e.g. `/admin/players`). Dashboard tokens only. Responses use the same envelope and errors (`01-conventions.md`). Lists accept `page`, `per_page`, `q` (search), `sort` and the filters listed, and return `meta`.

**Bilingual fields:** wherever the app shows text, the dashboard sends and receives both languages: `{ "title_ar": "...", "title_en": "..." }`. These docs write `title*` for such a pair.

**Permissions:** every endpoint belongs to one dashboard page. Each page has a permission key. A user without it gets `403` and doesn't see the page in the menu. The **owner** passes everything. (See Users & permissions below and `05-business-rules.md` → Permissions.)

| Page | Permission key |
|---|---|
| Overview | `overview` |
| Players + Player profile | `players` |
| Coaches & teams | `coaches` |
| Schedule & pitches | `schedule` |
| Private bookings | `private` |
| Attendance & evaluations | `perf` |
| Lineup | `lineup` |
| Subscriptions & activation | `subs` |
| POS + Shift, invoices & inventory | `pos` |
| Income & expenses | `finance` |
| Content & complaints | `content` |
| Academy pages | `info` |
| Banners & ads | `banners` |
| Notifications | `notifs` |
| Users & permissions | `users` (owner only by default) |
| Settings | `settings` |

---

## Auth (dashboard)

| Method | Path | Notes |
|---|---|---|
| POST | `/admin/auth/login` | `{ "username", "password" }` → `{ "token", "user": { "id", "name", "username", "is_owner", "permissions": ["players", "pos", ...] } }` |
| POST | `/admin/auth/logout` | |
| GET | `/admin/auth/me` | Same `user`. The dashboard builds its menu from `permissions` |
| POST | `/admin/auth/password` | Change own password `{ "current", "new" }` |

Suspended dashboard users get `403` on login. Too many failed logins lock the account for 15 minutes.

---

## Overview — `overview`

| Method | Path | Returns |
|---|---|---|
| GET | `/admin/overview?date=2026-11-12` | KPI cards, 6-month income/expense chart, today's sessions, pending registrations (top 5), late subscriptions (top 5), kit not received count, next match lineup status, new complaints count. Formulas in `06-dashboard-statistics.md` |
| GET | `/admin/search?q=` | Players, parents (by phone), coaches: `[ { "type": "player", "id", "label", "sub" } ]` |

Actions from Overview (activate, reject, send reminder) call the endpoints of their own pages.

---

## Players — `players`

| Method | Path | Notes |
|---|---|---|
| GET | `/admin/players` | Filters: `status` (`active`/`inactive`/`suspended`), `payment` (`paid`/`late`/`none`/`cash_pending`), `age`, `team_id`, `coach_id`, `kit` (`received`/`not_received`), `q` (name or parent phone). Tab counts in `meta.counts` |
| GET | `/admin/players/export?...` | Same filters → `.xlsx` |
| POST | `/admin/players` | Add a player from reception: name, age/birth year, position, kit_size, branch, team_id, shirt number, address, parent (existing `parent_id` or new `{ name, phone }`), health certificate file, photo |
| GET | `/admin/players/{id}` | Full profile: personal data, parent and siblings, health certificate (signed URL, review status, valid until), kit items, payments, attendance %, sessions, last evaluation + skills, coach note, transfers, private packages |
| PATCH | `/admin/players/{id}` | Edit any profile field (name, number, position, team, coach, kit size, address, schedule note…) |
| POST | `/admin/players/{id}/activate` | Activate (after review of certificate + payment). Sends "account activated" |
| POST | `/admin/players/{id}/reject` | `{ "reason" }` for a pending registration |
| POST | `/admin/players/{id}/suspend` · `/unsuspend` | `{ "reason" }` |
| POST | `/admin/players/{id}/freeze` | `{ "from", "to", "reason": "injury"\|"travel"\|"other" }` (rules: `05`) · `DELETE .../freeze` to end early |
| POST | `/admin/players/{id}/health-certificate/review` | `{ "status": "approved"\|"rejected", "valid_until" }` · `POST .../request-update` sends a notification asking for a new one |
| PATCH | `/admin/players/{id}/kit/{itemId}` | `{ "received": true, "received_at" }` |
| POST | `/admin/players/{id}/transfers` | `{ "title*", "subtitle*", "date", "to_team_id"? }` (moves the player when `to_team_id` is set) · `DELETE .../transfers/{tid}` |
| POST | `/admin/parents/{id}/reset-password` | Generates a temporary password and sends it by SMS |

---

## Coaches & teams — `coaches`

| Method | Path | Notes |
|---|---|---|
| GET/POST | `/admin/coaches` | Coach: name, phone (= app login), title/role text, status (`on_duty`/`off`/`leave`), photo. Creating one creates the coach's app account and sends the password by SMS |
| GET/PATCH/DELETE | `/admin/coaches/{id}` | Card stats: players, sessions/week, pending evaluations |
| GET/POST | `/admin/teams` | Team: name*, birth years / age range, coach_id, default pitch_id, training days + time, competitions (read only, from Content) |
| PATCH/DELETE | `/admin/teams/{id}` | A team with players can't be deleted (`422`) |

---

## Schedule & pitches — `schedule`

| Method | Path | Notes |
|---|---|---|
| GET | `/admin/sessions?from=&to=&pitch_id=&team_id=&coach_id=` | Week grid: team training, matches, private sessions |
| POST | `/admin/sessions` | `{ "type": "training"\|"match", "team_id", "coach_id", "pitch_id", "start", "duration_minutes", "title*", "repeat": { "weekly_until": "2027-01-31" }? }`. Match extra: `opponent`, `competition_id` |
| PATCH/DELETE | `/admin/sessions/{id}` | `?scope=one\|following` for repeating sessions. Changing time or cancelling notifies the team |
| GET | `/admin/sessions/conflicts?pitch_id=&coach_id=&start=&duration_minutes=` | Used before saving: overlapping pitch or coach bookings |
| GET/POST/PATCH/DELETE | `/admin/pitches` | name*, type (owned/rented), size text*, dimensions, surface*, floodlights, hourly rent (rented), photo. The public fields feed `GET /academy/info/pitches` |
| GET | `/admin/pitches/usage?week=` | Occupancy % per pitch |

---

## Private bookings — `private`

| Method | Path | Notes |
|---|---|---|
| GET | `/admin/private-bookings?status=awaiting_coach\|scheduled\|completed\|cancelled` | Each: player, package (`inside`/`outside`, sessions), source (`app`/`pos`), paid amount and status, preferred days/time, address (outside), assigned coach, sessions |
| GET | `/admin/private-bookings/{id}/coach-availability` | For each coach: free/busy against the preferred times and the proposed slots |
| POST | `/admin/private-bookings/{id}/assign` | `{ "coach_id", "sessions": [ { "start", "duration_minutes", "pitch_id"\|null, "place": "..." } ] }`. Validates coach + pitch conflicts (`422` with the clashing slot). Creates the private sessions, books the pitch, notifies the parent and the coach |
| PATCH | `/admin/private-bookings/{id}` | Change coach (future sessions only), reschedule a session, cancel |
| GET | `/admin/private-packages?active=1` | Running packages: used / total sessions, next session |

---

## Attendance & evaluations — `perf`

| Method | Path | Notes |
|---|---|---|
| GET | `/admin/attendance/sessions?from=&to=&team_id=` | Sessions with counts and status: `saved_by_coach` / `missing` / `edited_by_admin` |
| GET | `/admin/attendance/sessions/{id}` | Roster with marks |
| PUT | `/admin/attendance/sessions/{id}` | `{ "marks": { "p-1": "present"\|"absent"\|"excused" } }`. Logged as an admin edit. A change to absent notifies the parent |
| POST | `/admin/attendance/sessions/{id}/remind-coach` | |
| GET | `/admin/evaluations?month=2026-11&team_id=&coach_id=` | Player rows: scores per criterion, average, note, date, status (`done`/`due`) |
| GET | `/admin/evaluations/progress?month=` | Per coach: done / total |
| POST | `/admin/evaluations/remind?coach_id=` | |
| GET/POST/PATCH/DELETE | `/admin/evaluation-criteria` | key, name*, order, active. Scale is fixed 1–10. Feeds `app/config` |
| GET/PATCH | `/admin/evaluation-settings` | Cycle (monthly), deadline day (e.g. 28), visible to parent on save (bool), coach note visible (bool) |

---

## Lineup — `lineup`

| Method | Path | Notes |
|---|---|---|
| GET | `/admin/matches?upcoming=1` | |
| GET | `/admin/matches/{id}/lineup` | Formation, starters (slot order), bench, unavailable players (injured/suspended/unpaid) with reason, last edited by |
| PUT | `/admin/matches/{id}/lineup` | Same body as the coach app + `published`. Publishing notifies players and parents of the team |

---

## Subscriptions & activation — `subs`

| Method | Path | Notes |
|---|---|---|
| GET | `/admin/subscriptions/summary?month=` | KPI cards (paid this month, late + amount due, pending confirmation, frozen, subscription income) |
| GET | `/admin/payments?status=needs_action\|late\|frozen\|all` | Rows: player, item, amount, method, date, status, available action |
| POST | `/admin/payments/{id}/confirm` | Confirms a pending cash/Fawry/transfer payment, and activates the account if needed |
| POST | `/admin/subscriptions/remind` | `{ "player_ids": [...] }` or `{ "all_late": true }` |
| GET/PUT | `/admin/prices` | Subscription monthly + quarterly, perks*, visibility; private inside/outside: title*, subtitle*, tiers `[ { sessions, price } ]`, visible. Feeds the app offers and the POS |
| GET/PUT | `/admin/subscription-rules` | due_mode (`fixed_day` + `day: 15` / `from_join_date`), grace_days, auto_suspend_after_days, sibling_discount_percent (+ applies_to: second/each additional), freeze max_days + times_per_season, reminder offsets (days before + on due day) |

---

## POS — `pos`

| Method | Path | Notes |
|---|---|---|
| GET | `/admin/pos/catalog` | Categories and items: subscriptions & private (from prices), kit & gear (from inventory, with sizes and stock), trips (from Content, seats left) |
| GET | `/admin/pos/customers/{playerId}/dues` | Open dues: unpaid/late subscription periods, unpaid trip bookings, kit paid-for but not handed over; sibling discount eligibility |
| POST | `/admin/pos/invoices` | See body below |
| POST | `/admin/pos/invoices/{id}/hold` · `/resume` · `/cancel` | Held invoices |
| GET | `/admin/pos/invoices?shift_id=&status=` | Shift invoices |
| GET | `/admin/pos/invoices/{id}/receipt` | Printable receipt (HTML/PDF). Also sent to the parent's app history |
| POST | `/admin/pos/invoices/{id}/refund` | `{ "lines": [...]?, "reason", "approval_pin"\|"approved_by" }`. Needs a manager (permission `refund`, see Users). Same method as the original payment |
| POST | `/admin/pos/shifts/open` | `{ "opening_cash" }` (one open shift per cashier) |
| GET | `/admin/pos/shifts/current` | Totals: opening, cash, electronic, refunds, expected in drawer, invoice count |
| POST | `/admin/pos/shifts/{id}/close` | `{ "counted_cash", "note" }` → difference recorded. Shift report PDF |
| GET/POST/PATCH | `/admin/inventory/items` | name*, category (`kit`/`gear`), price, sizes `[ "8","10",... ]` or none, active |
| POST | `/admin/inventory/items/{id}/stock` | `{ "size": "11", "qty": 10, "note" }` (add stock); low-stock threshold per item |

`POST /admin/pos/invoices` body:

```json
{
  "customer": { "player_id": "p-7" },
  "lines": [
    { "type": "subscription", "ref": "monthly", "period_start": "2026-11-15", "qty": 1 },
    { "type": "due", "ref": "trip-booking-31" },
    { "type": "item", "item_id": "kit-training", "size": "11", "qty": 1 }
  ],
  "discount": { "type": "sibling" },
  "payment": { "method": "cash", "received": 1300 },
  "kit_handed_over": true,
  "note": ""
}
```

- `customer` can be `{ "walk_in": true }`: then only `item` lines are allowed.
- `discount.type`: `none` · `sibling` (on subscription lines only, rate from rules) · `manual` (`amount` + `reason`, needs the `refund` permission or manager approval).
- `payment.method`: `cash` · `card` · `wallet` · `instapay` (+ `reference` for non-cash).
- The server prices every line itself. Response: invoice with number `INV-YYMM-NNNN`, totals, change due, and the effects applied (account activated, subscription extended to…, trip seat confirmed, stock decreased, kit marked received).

---

## Income & expenses — `finance`

| Method | Path | Notes |
|---|---|---|
| GET | `/admin/finance/summary?period=month\|year&date=` | Income, expenses, net, margin, cash in safe; income by source; expenses by category (`06`) |
| GET | `/admin/finance/ledger?type=in\|out\|all&from=&to=&category_id=` | All money movements: date, description, category, method, by, amount (+/−). Income rows are created automatically by payments, POS, banners |
| GET | `/admin/finance/report.pdf?...` | |
| GET/POST | `/admin/expense-categories` | `{ "name" }` — **added by hand by the user**. Sorted by name or custom order |
| PATCH | `/admin/expense-categories/{id}` | Rename (old expenses follow the new name) |
| DELETE | `/admin/expense-categories/{id}` | If expenses use it → archived instead (hidden from the picker, kept in reports) |
| POST | `/admin/expenses` | `{ "category_id", "amount", "date", "paid_from": "safe"\|"bank"\|"wallet", "description", "receipt": file? }` |
| PATCH/DELETE | `/admin/expenses/{id}` | Logged in the audit log |
| POST | `/admin/finance/safe-count` | `{ "counted" }` cash count of the safe |

---

## Content & complaints — `content`

| Resource | Endpoints | Fields |
|---|---|---|
| News | `GET/POST /admin/news`, `GET/PATCH/DELETE /admin/news/{id}` | title*, body*, tag* (category), image, status (`draft`/`scheduled`/`published`), publish_at, `notify_on_publish` (bool). Views count |
| Competitions | `/admin/competitions` (+ `/{id}`) | kind (`league`/`cup`/`competition`), title*, subtitle*, team_id, season, current rank text, points, played, status |
| Matches/results | `/admin/competitions/{id}/matches` | opponent*, date, pitch, goals_for, goals_against (null until played). Feeds `results` / `next_match` |
| Transfers shown in Tournaments | (from Player profile → transfers) | |
| Trips | `/admin/trips` (+ `/{id}`) | title*, date, duration text*, details*, includes*, price, capacity, program* (list of lines), image, status (`draft`/`open`/`closed`), `notify_on_open` |
| Trip bookings | `GET /admin/trips/{id}/bookings` | Player, paid/pending, method; export |
| Forum events | `/admin/events` (+ `/{id}`) | title*, date-time, place*, description*, remind_day_before (bool) |
| Complaints | `GET /admin/complaints?status=new\|in_progress\|closed&category=` | ticket, category, message, from (parent + player), created_at |
| | `POST /admin/complaints/{id}/reply` | `{ "message" }` → in-app notification to the parent with the ticket number; status → `in_progress` unless `close: true` |
| | `PATCH /admin/complaints/{id}` | status, assigned_to (dashboard user) |

---

## Academy pages — `info`

| Endpoints | Notes |
|---|---|
| `GET/PUT /admin/academy-info/header` | name*, branch*, logo, values* (ordered list) |
| `GET/PUT /admin/academy-info/articles/{slug}` | slugs: about, vision, goalkeepers, rules, terms, kit. title*, intro*, image, sections `[ { heading*, body*, bullets* } ]`, visible |
| `/admin/academy-info/achievements` (+ `/{id}`) | year, title*, team*, rank (1/2/3/null) |
| `GET/PUT /admin/academy-info/first-team` | name*, team_id (squad source), hidden_player_ids, staff `[ { name*, role* } ]` |
| (pitches) | Public fields of `/admin/pitches` |
| `/admin/academy-info/programs` (+ `/{id}`) | title*, ages*, schedule*, monthly_fee, focus* (list), order |
| `/admin/academy-info/partners` (+ `/{id}`) | kind (`sponsor`/`partner`), name*, description*, since, logo, order |
| `GET/PUT /admin/academy-info/contact` | phones[], whatsapp, email, address*, map lat/lng, hours*, socials `[ { platform, handle, url } ]` |
| `PATCH /admin/academy-info/sections/{key}` | `{ "visible": false }` hides a tile in the app |

---

## Banners & ads — `banners`

| Method | Path | Fields / notes |
|---|---|---|
| GET | `/admin/banners` | Ordered list with status (`live`/`scheduled`/`ended`/`off`), views, clicks |
| POST | `/admin/banners` | title*, subtitle*, tag*, image (1200×600 recommended), link `{ type: "route"\|"url"\|null, target }`, audience (`parents_players`/`everyone`/`inactive_accounts`), starts_at, ends_at, advertiser, ad_price, active |
| PATCH/DELETE | `/admin/banners/{id}` | |
| PUT | `/admin/banners/order` | `{ "ids": ["b-2", "b-1", ...] }` |

Saving a banner with `ad_price > 0` creates (or updates) an income row in the "Banners & ads" category.

---

## Notifications — `notifs`

| Method | Path | Notes |
|---|---|---|
| POST | `/admin/notifications` | `{ "audience": "all"\|"parents"\|"players"\|"coaches"\|"team"\|"players_list"\|"late_payers", "team_id"?, "player_ids"?, "type", "route"?, "title*", "body*", "send_at"? }` → returns recipient count. Without `send_at`: sent now |
| GET | `/admin/notifications/estimate?audience=...` | Recipient count before sending |
| GET | `/admin/notifications?from=&to=` | History: title, audience, sender (user or "automatic"), sent at, read % |
| GET/PUT | `/admin/notification-rules` | The automatic notifications and their on/off + timing (list in `07-notifications.md`) |

---

## Users & permissions — `users` (owner)

| Method | Path | Notes |
|---|---|---|
| GET | `/admin/users` | name, username, job title, phone, status, is_owner, page count, last login |
| POST | `/admin/users` | `{ "name", "username", "password", "job_title", "phone", "permissions": ["overview","players","pos", ...] }` |
| PATCH | `/admin/users/{id}` | Any field + `permissions`. The owner's permissions can't be reduced |
| POST | `/admin/users/{id}/password` | Set a new password (or `{ "generate": true }` → returns it once) |
| POST | `/admin/users/{id}/suspend` · `/activate` | Suspending revokes their tokens at once |
| GET | `/admin/users/{id}/activity` | Audit log entries of this user |
| GET | `/admin/permission-presets` | reception, accountant, content manager, coach → permission lists (editable) |

Extra (not a page): `refund` = may approve refunds and manual discounts. Shown as a switch on the user.

---

## Settings — `settings`

| Endpoints | Notes |
|---|---|
| `GET/PUT /admin/settings/academy` | auto-activate after online payment, health certificate required, subscription reminders on, absence notification on, coach publishes lineup himself |
| `GET/PUT /admin/settings/payment-methods` | card, wallet, instapay, fawry, cash at academy: on/off (feeds `app/config` → `payment_methods`) |
| `GET/PUT /admin/settings/app` | welcome image + slogan*, branches `[ { key, name* } ]`, age range, kit sizes, default language, min app version, maintenance (on + message*), about-app text* |

---

## Audit log (all pages)

`GET /admin/audit-log?user_id=&entity=&from=&to=` (owner) — every create/update/delete/approval in the dashboard: user, action, entity, before/after, time, IP.
