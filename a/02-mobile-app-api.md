# 02 — Mobile App API (exact contract)

This is what the Flutter app **already sends and parses**. Key names, enum values and nesting must match exactly. Where a field is optional, the app handles `null` or a missing key.

Every response is wrapped in `{ "data": ... }` (see `01-conventions.md`). The examples below show only the content of `data`.

The last column of each table says which **dashboard page** controls that data.

---

## 0. Shared objects

These objects appear inside many responses.

### Player (`PlayerSummary`)

```json
{ "id": "p-1", "name": "Youssef Ahmed Mahmoud", "number": 10, "age": 11, "team": "U-11 (born 2015)", "position": "midfielder" }
```

| Field | Type | Notes | Controlled from |
|---|---|---|---|
| `id` | string | | — |
| `name` | string | Full name | Players / Player profile |
| `number` | int \| null | Shirt number. `null` until assigned | Player profile |
| `age` | int \| null | | Player profile |
| `team` | string \| null | Display name of the team | Coaches & teams |
| `position` | enum \| null | `goalkeeper` · `defender` · `midfielder` · `forward` | Player profile |

### Training session (`TrainingSession`)

```json
{
  "id": "s-2026-11-14-u11",
  "title": "Skills training",
  "start": "2026-11-14T17:00:00+02:00",
  "duration_minutes": 90,
  "pitch": "Pitch 2",
  "coach": "Coach Mahmoud Saeed",
  "team": "U-11 (born 2015)",
  "type": "training",
  "attendance": "upcoming"
}
```

| Field | Type | Notes | Controlled from |
|---|---|---|---|
| `start` | date-time | With offset | Schedule & pitches / Private bookings |
| `duration_minutes` | int | Default 90 if missing | Schedule |
| `pitch`, `coach`, `team` | string | Display names | Schedule |
| `type` | enum | `training` · `private` · `match` | Schedule / Private bookings |
| `attendance` | enum | `present` · `absent` · `upcoming`. Unknown values show as `upcoming` | Coach app / Attendance & evaluations |

### Subscription status (`SubscriptionStatus`)

```json
{ "plan": "monthly", "paid": false, "due_date": "2026-11-15T00:00:00+02:00", "amount": 850 }
```

| Field | Type | Notes |
|---|---|---|
| `plan` | enum | `monthly` · `quarterly` |
| `paid` | bool | Current period paid? |
| `due_date` | date-time | **Next** due date if paid, otherwise the date the unpaid period was due. The app shows "due in N days" / "overdue" from it |
| `amount` | number | Price of the current plan |

Rules for these values are in `05-business-rules.md` → Subscriptions. Prices come from the Subscriptions page.

### News item

```json
{
  "id": "n-1",
  "title": "New winter training times for every age group",
  "published_at": "2026-11-11T10:00:00+02:00",
  "image": "https://cdn.../news/n-1.jpg",
  "body": "Starting next week, winter times apply...\n\nEach player's times appear on the schedule page.",
  "tag": "Training"
}
```

- `body` is plain text. Paragraphs are separated by a blank line (`\n\n`).
- `image` and `tag` are optional.
- Only **published** news whose publish time has passed. Newest first.
- Controlled from: **Content → News**.

---

## 1. Auth & account

### `POST /auth/login`

Request:

```json
{ "phone": "01001234567", "password": "secret1", "role": "parent" }
```

`role` is the tab the user picked on the login screen: `parent` · `player` · `coach`. If the phone exists but with a different role, return `422` with a clear message. For `player`, login requires `can_login = true` and `player_phone` set from **Dashboard → Player profile**.

Response:

```json
{
  "token": "eyJ...",
  "user": {
    "id": "u-1",
    "name": "Ahmed Mahmoud",
    "phone": "01001234567",
    "role": "parent",
    "status": "active",
    "players": [ { "id": "p-1", "name": "...", "number": 10, "age": 11, "team": "...", "position": "midfielder" } ]
  }
}
```

| `user` field | Notes |
|---|---|
| `role` | `parent` · `player` · `coach` |
| `status` | `active` · `inactive` (registered, not activated yet) · `suspended` (unpaid past the limit, or stopped by the admin). `inactive` and `suspended` users only reach the offers and payment screens |
| `players` | Parent: all their players (in display order). Player: themselves only. Coach: `[]` |

Wrong password → `422` with message "Wrong mobile number or password".

### `POST /auth/register` (multipart)

The parent registers a new player from the app. Fields:

| Field | Type | Rules |
|---|---|---|
| `player_name` | string | Required, 3–60 chars |
| `age` | int | 4–17 (range comes from config) |
| `kit_size` | int | Size expressed as an age, from the configured list |
| `position` | enum | `goalkeeper` · `defender` · `midfielder` · `forward` |
| `branch` | string | Branch key, e.g. `obour` (from config) |
| `parent_phone` | string | 11-digit Egyptian mobile. If it already belongs to a parent, return `422` on `parent_phone` ("already registered, sign in") |
| `password` | string | Required (min 6 chars) if option (b) is used; avoids SMS cost per registration |
| `health_certificate` | file | Required (image or pdf) |
| `photo` | file | Optional |

Response: same shape as login (`token` + `user`), with `status: "inactive"`. The new player is in `players` with `number: null`, `team: null`.

What happens on the dashboard: the request appears in **Overview → pending registrations** and **Players → awaiting activation** with the certificate.

> **Password:** the current register screen has no password field. Decide one of these: (a) send the parent a one-time password by SMS after registration, or (b) add `password` to this request. Option (b) needs one more field in the app. See `08-delivery-plan.md`.

### Endpoints to add (the app will wire them)

| Endpoint | Purpose |
|---|---|
| `GET /auth/me` | Same `user` object as login. Called on app start to refresh `status` (e.g. after a cash payment was confirmed at reception) |
| `POST /auth/logout` | Revoke the token and unregister the device token |
| `POST /auth/password/forgot` `{ "phone": "..." }` | Sends an SMS code (the login screen already has "Forgot password?") |
| `POST /auth/password/reset` `{ "phone", "code", "password" }` | Sets a new password |
| `POST /devices` `{ "token": "<FCM token>", "platform": "ios"\|"android", "language": "ar" }` | Register for push notifications (see `07-notifications.md`) |
| `DELETE /devices/{token}` | On logout |
| `POST /players` (multipart, `role = parent`) | Authenticated parent registers an additional child (same fields as `/auth/register` except `parent_phone`/`password`); sibling discount applies on activation |

### `GET /app/config` (to add, no auth needed)

All the settings the app currently hard-codes. They move here and are edited from **Settings → App settings / Payment methods**:

```json
{
  "academy": { "name": "Al-Nosour Football Academy", "logo": "https://...", "values": ["Excellence", "Ambition", "Respect", "Discipline"] },
  "welcome": { "image": "https://.../welcome.jpg", "slogan": "Everything about your player in one place" },
  "branches": [ { "key": "obour", "name": "Obour City branch" } ],
  "registration": { "min_age": 4, "max_age": 17, "kit_sizes": [8, 10, 11, 12, 14], "health_certificate_required": true },
  "payment_methods": ["instapay", "wallet", "bank_transfer", "cash"],
  "manual_payment_accounts": [
    {
      "id": "pa-1",
      "method": "instapay",
      "title": "Al-Nosour InstaPay",
      "account_number": "nosour@instapay",
      "account_name": "Al-Nosour Academy",
      "instructions": "Send the exact amount and upload the transfer screenshot."
    }
  ],
  "cash_at_academy": true,
  "evaluation_criteria": [ { "key": "technique", "name": "Technical skills" }, { "key": "fitness", "name": "Fitness" }, { "key": "discipline", "name": "Discipline & commitment" }, { "key": "teamwork", "name": "Teamwork" } ],
  "about_app": "The official app of Al-Nosour Football Academy, Obour City branch.",
  "min_app_version": "1.0.0",
  "maintenance": { "enabled": false, "message": null }
}
```

---

## 2. Parent / player screens

All `/players/{playerId}/...` endpoints: the caller must be that player, or the parent of that player.

### `GET /players/{playerId}/home`

```json
{
  "player": { "id": "p-1", "name": "...", "number": 10, "age": 11, "team": "...", "position": "midfielder" },
  "next_session": { "...TrainingSession": "..." },
  "attendance": { "attended": 4, "total": 5 },
  "subscription": { "plan": "monthly", "paid": false, "due_date": "2026-11-15T00:00:00+02:00", "amount": 850 },
  "news": [ { "...NewsItem": "..." } ]
}
```

| Field | Rule |
|---|---|
| `next_session` | First session of this player starting **after now** (team training, private or match). `null` if none in the next 8 days |
| `attendance.attended` / `total` | This calendar month: sessions marked present / sessions already marked (present + absent) |
| `news` | Latest 2 published news |

### `GET /academy/banners` (new, the app already calls it)

Banners at the top of the home screen. **Banners** page in the dashboard.

```json
[
  {
    "id": "b-1",
    "title": "20% off Nile Sports boots",
    "subtitle": "For academy players · show your player card",
    "image": "https://cdn.../banners/b-1.jpg",
    "tag": "Ad",
    "link": { "type": "url", "target": "https://www.example.com" }
  },
  {
    "id": "b-2",
    "title": "Ain Sokhna trip: registration is open",
    "subtitle": "Limited seats · book in the app",
    "image": null,
    "tag": "Academy",
    "link": { "type": "route", "target": "/trips" }
  }
]
```

- Only banners that are **active** and whose `starts_at <= now <= ends_at`, matching the caller's audience, in dashboard order.
- `link` is optional. `type`: `route` (a page inside the app, must start with `/`, see the route list in `07-notifications.md`) or `url` (http/https). Anything else is ignored by the app.
- Record a **view** when served and a **click** via `POST /academy/banners/{id}/click` (to add; for the stats on the Banners page).

### `GET /players/{playerId}/schedule?from=2026-11-14&to=2026-11-21`

Array of `TrainingSession` between the two dates (inclusive), any order (the app sorts them). Includes team training, matches and **private sessions assigned to this player**.

### `GET /players/{playerId}/attendance?year=2026&month=11`

```json
{
  "year": 2026, "month": 11,
  "present": 12, "absent": 1, "excused": 1, "upcoming": 7,
  "records": [ { "date": "2026-11-02", "status": "present" }, { "date": "2026-11-04", "status": "absent" } ]
}
```

One record per session day in that month. `status`: `present` · `absent` · `excused` · `upcoming`.

### `GET /players/{playerId}` (profile)

```json
{
  "id": "p-1", "name": "Youssef Ahmed Mahmoud", "number": 10, "position": "midfielder", "age": 11,
  "team": "U-11 (born 2015)", "branch": "Obour branch", "coach": "Coach Mahmoud Saeed",
  "kit_size": 11, "kit_received": true,
  "address": "Obour · District 9",
  "joined_at": "2025-02-03",
  "account_status": "active",
  "stats": { "sessions": 46, "last_rating": 8.2, "tournaments": 2 },
  "transfers": [ { "title": "Promoted to the U-11 first team", "subtitle": "Technical staff decision", "date": "2026-09-01" } ]
}
```

| Field | Rule | Controlled from |
|---|---|---|
| `kit_received` | true when **all** kit items due to the player were handed over | Player profile → Kit / POS "kit handed over" |
| `account_status` | Same values as `user.status` | Subscriptions / Player profile |
| `stats.sessions` | Sessions attended this season | computed |
| `stats.last_rating` | Overall of the latest evaluation | computed |
| `stats.tournaments` | Competitions the player's team takes part in this season | Content → Tournaments |
| `transfers` | Newest first | Player profile → Transfers |

### `GET /players/{playerId}/evaluation`

Latest monthly evaluation.

```json
{
  "period": "October 2026",
  "overall": 8.2,
  "previous": 7.6,
  "coach": "Coach Mahmoud",
  "note": "Clear progress in short passing and discipline...",
  "skills": [
    { "key": "technique", "name": "Technical skills", "score": 8.5 },
    { "key": "fitness", "name": "Fitness", "score": 7.8 },
    { "key": "discipline", "name": "Discipline & commitment", "score": 9.0 },
    { "key": "teamwork", "name": "Teamwork", "score": 8.6 }
  ],
  "trend": [ { "label": "Jul", "score": 6.8 }, { "label": "Aug", "score": 7.1 }, { "label": "Sep", "score": 7.6 }, { "label": "Oct", "score": 8.2 } ]
}
```

- `overall` = average of the skill scores (one decimal). `previous` = last month's overall, or `null`.
- `skills[].name` comes from the criteria configured on **Attendance & evaluations** (in the request language).
- `trend`: last 4–6 months, oldest first. `label` = short month name in the request language.
- If the player has no evaluation yet → `404`. The app shows an empty state.

### `GET /players/{playerId}/subscriptions`

```json
{
  "status": { "plan": "monthly", "paid": false, "due_date": "2026-11-15T00:00:00+02:00", "amount": 850 },
  "subscription_offer": {
    "monthly": 850,
    "quarterly": 2400,
    "perks": ["3 team sessions a week", "Attendance and technical evaluations"]
  },
  "private_offers": [
    {
      "type": "inside",
      "title": "Private training",
      "subtitle": "At the academy pitches",
      "tiers": [ { "sessions": 1, "price": 300 }, { "sessions": 4, "price": 1100 }, { "sessions": 8, "price": 2000 } ]
    },
    {
      "type": "outside",
      "title": "Private training",
      "subtitle": "Off-site · at a place you choose",
      "tiers": [ { "sessions": 1, "price": 450 }, { "sessions": 4, "price": 1700 }, { "sessions": 8, "price": 3200 } ]
    }
  ],
  "history": [
    { "title": "October subscription · Monthly", "date": "2026-10-12", "method": "wallet", "amount": 850, "status": "paid" }
  ]
}
```

| Field | Rule | Controlled from |
|---|---|---|
| `subscription_offer.monthly` / `quarterly` | Current prices **after** the sibling discount for this player, if it applies | Subscriptions → Prices & rules |
| `perks` | Text lines | Subscriptions → Prices |
| `private_offers[].type` | `inside` · `outside` | Subscriptions → Prices |
| `history` | All payments of this player, **from the app and from the POS**, newest first | Subscriptions / POS |
| `history[].method` | `instapay` · `wallet` · `bank_transfer` · `cash` · `card` · `fawry` (the app shows unknown methods generically) | |
| `history[].status` | `paid` · `pending` (awaiting proof review, Fawry code not paid yet, or cash not confirmed) · `rejected` · `refunded` | |

### `POST /payments`

The app sends **no card data** to this endpoint (see Payments in `05-business-rules.md`).

Request:

```json
{
  "player_id": "p-1",
  "kind": "subscription",
  "title": "monthly",
  "amount": 850,
  "reference": "monthly",
  "method": "card"
}
```

| Field | Values |
|---|---|
| `kind` | `subscription` · `privateTraining` · `trip` |
| `reference` | subscription: `monthly` / `quarterly` · privateTraining: `inside-4`, `outside-1`, … (`<type>-<sessions>`) · trip: the trip `id` |
| `title` | Display title (trips and private sessions); for subscriptions the same as `reference` |
| `amount` | What the app showed. **The server recalculates the price from its own data** and refuses (`422`) if they differ |
| `method` | `instapay` · `wallet` · `bank_transfer` · `cash` · (optional Phase 2 gateway: `card` · `fawry`) |

Response:

```json
{ "payment_id": "pay-42", "receipt_id": "R-2611-0042", "amount": 850, "status": "pending", "account_activated": false, "fawry_code": null }
```

| Field | Rule |
|---|---|
| `payment_id` | Payment ID used when uploading a manual transfer proof via `POST /payments/{paymentId}/proof` |
| `status` | `paid` (instant gateway confirmation) or `pending` (manual transfer waiting for proof/review, cash at academy, or Fawry) |
| `account_activated` | `true` when this payment activated an `inactive`/`suspended` account (auto-activation setting on) |
| `fawry_code` | Reference code to pay at Fawry, only for `fawry` |

Refusal → `402` with a translated `message`.

### `POST /payments/{paymentId}/proof` (multipart, manual transfers)

Uploads the transfer receipt for a `pending` manual payment (`instapay`, `wallet`, `bank_transfer`) so it appears in the dashboard's **Subscriptions → Payment proofs** review queue.

| Field | Type | Rules |
|---|---|---|
| `proof` | file | Required (jpg, png, webp, pdf; max 5 MB) |
| `payment_account_id` | string | Optional, ID from `GET /app/config` → `manual_payment_accounts` |
| `reference_number` | string | Optional transfer reference |
| `sender_phone` | string | Optional sender mobile/account |

Response: `{ "payment_id": "pay-42", "proof_status": "pending_review" }`. Once reception confirms the proof in the dashboard, the payment becomes `paid`, the subscription/booking/trip is applied, the account activates if applicable, and the parent receives the `payment_receipt` notification.

> **Optional Gateway flow (Phase 2):** if an online gateway (Paymob or another) is enabled for `card`/`wallet`, the server creates the payment at the gateway and returns a `checkout_url` or `payment_key` with `status: "pending"`, and the gateway's **webhook** confirms it. See `08-delivery-plan.md`.

### Private training booking (to add)

Today the app pays for a private package with `POST /payments` (`kind: privateTraining`). The dashboard then assigns the coach (**Private bookings** page). To also collect the preferred times:

`POST /private-bookings`

```json
{ "player_id": "p-1", "offer": "inside-4", "preferred_days": ["sun", "tue"], "preferred_time": "after 18:00", "address": null, "notes": "" }
```

Response: `{ "id": "pb-17", "status": "awaiting_coach" }`. The payment then references the booking (`reference: "pb-17"`). After the coach is assigned, the sessions appear in `/players/{id}/schedule` with `type: "private"`.

---

## 3. Academy content

### `GET /academy/news`

Array of News items (see §0), newest first. Published only.

### `GET /academy/trips`

```json
[
  {
    "id": "tr-1",
    "title": "Ain Sokhna trip",
    "date": "2026-12-05T07:00:00+02:00",
    "details": "A full day by the sea with games and activities.",
    "includes": "Transport and meals",
    "price": 450,
    "seats_left": 12,
    "program": ["07:00 Departure from the academy", "10:00 Beach and activities", "17:00 Return"]
  }
]
```

Upcoming published trips only, soonest first. `seats_left` = capacity − paid bookings. When it reaches 0, `POST /payments` for that trip returns `422` ("fully booked"). Controlled from **Content → Trips**.

### `GET /academy/tournaments`

```json
{
  "competitions": [
    { "id": "c-1", "kind": "league", "title": "Cairo District League 2026", "subtitle": "U-11", "rank": "2", "points": 16, "played": 7 }
  ],
  "results": [
    { "opponent": "Al-Sokour", "date": "2026-11-08T11:00:00+02:00", "goals_for": 3, "goals_against": 1, "competition": "Cairo District League" }
  ],
  "next_match": { "opponent": "Al-Forsan", "date": "2026-11-14T11:00:00+02:00", "pitch": "Pitch 1" }
}
```

- `kind`: `league` · `cup` · `competition`. `rank` is a string (`"2"`, or `"QF"` for a cup round, `"-"` when unknown).
- For a parent/player: competitions and results **of the player's team** (the app sends no player id; use the user's first player, or add `?player_id=` later). For a coach: their teams.
- `next_match` may be `null`.
- Controlled from **Content → Tournaments** (results entered there or after the match).

### Academy pages (`/academy/info/...`)

Controlled from **Academy pages** in the dashboard. All texts are in the request language.

#### `GET /academy/info/articles/{slug}`

Slugs used by the app: `about` · `vision` · `goalkeepers` · `rules` · `terms` · `kit`.

```json
{
  "slug": "about",
  "title": "About us",
  "intro": "Al-Nosour Football Academy develops players aged 4 to 17...",
  "image": "https://...",
  "sections": [
    { "heading": "Our story", "body": "Started in 2016...", "bullets": [] },
    { "heading": "Why Al-Nosour?", "body": "", "bullets": ["Certified coaches", "Monthly technical evaluation"] }
  ]
}
```

A hidden article → `404`.

#### `GET /academy/info/achievements`

```json
[ { "year": 2025, "title": "Cairo District League", "team": "U-13", "rank": 1 } ]
```

`rank`: `1` gold · `2` silver · `3` bronze · `null` award/honour. Any order (the app sorts newest year first).

#### `GET /academy/info/first-team`

```json
{
  "name": "First team · born 2008",
  "staff": [ { "name": "Coach Mahmoud Fathy", "role": "Head coach" } ],
  "squad": [ { "id": "p-90", "name": "...", "number": 1, "age": 18, "team": "First team", "position": "goalkeeper" } ]
}
```

`squad` = active players of the team chosen on the Academy pages screen, minus the ones hidden there.

#### `GET /academy/info/pitches`

```json
[ { "name": "Main pitch", "surface": "Natural grass", "size": "11-a-side · 100×64 m", "floodlights": true, "image": "https://..." } ]
```

#### `GET /academy/info/programs`

```json
[ { "title": "Juniors", "ages": "7–11 years", "schedule": "3 times a week · 90 min", "monthly_fee": 850, "focus": ["Skills", "Team play"] } ]
```

#### `GET /academy/info/partners/{kind}`

`kind`: `sponsor` or `partner`.

```json
[ { "name": "Nile Sports", "kind": "sponsor", "description": "Official kit sponsor", "since": 2023 } ]
```

(A `logo` URL may be added; the app ignores unknown keys.)

#### `GET /academy/info/contact`

```json
{
  "phones": ["01001234567", "01112345678"],
  "whatsapp": "01001234567",
  "email": "info@nosour-academy.com",
  "address": "District 9, Obour City, Qalyubia",
  "hours": "Daily 3:00 PM – 10:00 PM except Friday",
  "socials": [
    { "platform": "facebook", "handle": "Al-Nosour Academy", "url": "https://facebook.com/..." },
    { "platform": "instagram", "handle": "@nosour.academy", "url": "https://instagram.com/..." }
  ]
}
```

`platform`: `facebook` · `instagram` · `tiktok` · `youtube` · `whatsapp` (others are ignored). The "Our pages" screen uses the same `socials`.

#### `GET /academy/info/events`

The forum (meetings, workshops, family days). Controlled from **Content → Forum events**.

```json
[ { "id": "e-1", "title": "Parents forum", "date": "2026-11-20T18:00:00+02:00", "place": "Academy hall", "description": "..." } ]
```

Return upcoming events. The app also hides past ones.

#### `POST /academy/complaints`

```json
{ "category": "schedule", "message": "The U-9 session started 30 minutes late on Monday." }
```

- `category`: `coaching` · `schedule` · `payments` · `facilities` · `other`.
- `message`: at least 10 characters → otherwise `422` on `message`.

Response: `{ "ticket": "NS-1114-2443" }` (format `NS-MMDD-xxxx`, unique). It appears in **Content → Complaints**, and the reply comes back as a notification.

---

## 4. Notifications

### `GET /notifications`

```json
[
  {
    "id": "nt-31",
    "type": "payment",
    "title": "November subscription due in 3 days",
    "body": "Pay from the app to keep the account active.",
    "created_at": "2026-11-12T09:00:00+02:00",
    "read": false,
    "route": "/subscriptions"
  }
]
```

- `type` (sets the icon): `payment` · `session` · `evaluation` · `attendance` · `trip` · `lineup` · `news` · `general`.
- `route`: app page to open on tap (optional). Allowed routes are listed in `07-notifications.md`.
- Last 60 days, newest first. The unread count on the bell = items with `read: false`.

### `POST /notifications/read`

`{ "ids": ["nt-31", "nt-29"] }` → `204` (or `{ "data": null }`). The app sends all visible unread ids when the page opens.

---

## 5. Coach area (`role = coach`)

### `GET /coach/today`

```json
{
  "coach": { "name": "Mahmoud Saeed" },
  "stats": { "sessions_today": 3, "players": 37, "pending_evaluations": 6 },
  "sessions": [ { "id": "s-41", "team": "U-11 (born 2015)", "title": "Skills training", "start": "2026-11-14T17:00:00+02:00", "pitch": "Pitch 2", "players_count": 18 } ],
  "next_match": { "id": "m-7", "title": "Al-Nosour × Al-Forsan", "date": "2026-11-14T11:00:00+02:00", "lineup_published": false }
}
```

- `sessions`: today's sessions of this coach (team and private), by time.
- `players`: active players in the coach's teams.
- `pending_evaluations`: players without an evaluation for the current month.
- `next_match`: next match of one of the coach's teams, or `null`.

### `GET /coach/sessions/{sessionId}/roster`

```json
{
  "session": { "id": "s-41", "team": "U-11 (born 2015)", "title": "Skills training", "pitch": "Pitch 2" },
  "players": [ { "id": "p-1", "name": "...", "number": 10, "age": 11, "team": "...", "position": "midfielder" } ],
  "marks": { "p-1": "present", "p-4": "absent" }
}
```

`players` = active players of that team (or the one player of a private session). `marks` = what was already saved (empty object if nothing).

### `POST /coach/sessions/{sessionId}/attendance`

`{ "marks": { "p-1": "present", "p-4": "absent" } }` → `204`.

- Marks: `present` · `absent`. Saving again overwrites.
- Allowed from 30 minutes before the start until the end of the same day. After that, only the dashboard can edit.
- Triggers the **absence notification** to the parents of absent players (if on in Notifications).

### `GET /coach/evaluations/pending`

Array of Players (shared object) who still need this month's evaluation.

### `POST /coach/evaluations`

```json
{ "player_id": "p-1", "scores": { "technique": 8, "fitness": 7, "discipline": 9, "teamwork": 8 }, "note": "Better short passing." }
```

- `scores`: one integer 1–10 for **each** configured criterion key (from `GET /app/config` → `evaluation_criteria`).
- One evaluation per player per month (resubmitting replaces it until the monthly deadline).
- It's visible to the parent immediately, and the "new evaluation" notification is sent.

### `GET /coach/matches/{matchId}/lineup`

```json
{
  "match_id": "m-7",
  "title": "Al-Nosour × Al-Forsan",
  "subtitle": "Saturday 14 Nov · 11:00 AM · Pitch 1",
  "formation": "4-3-3",
  "starters": [ { "...Player": "11 items, goalkeeper first" } ],
  "bench": [ { "...Player": "..." } ],
  "published": false,
  "updated_by": "Coach Mahmoud"
}
```

`formation`: `4-3-3` · `4-4-2` · `3-5-2` · `4-2-3-1`. `starters` are in slot order (index 0 = goalkeeper, then defence, midfield, attack, as the app draws them).

### `PUT /coach/matches/{matchId}/lineup`

Request:

```json
{ "formation": "4-3-3", "starters": [ { "...Player": "" } ], "bench": [ { "...Player": "" } ], "published": true }
```

Response: the saved lineup (same as GET). `published: true` sends the lineup notification to the team. If **"coach publishes the lineup himself"** is off in Settings, the server saves it as a draft and returns `published: false` until the admin publishes it from the Lineup page.
