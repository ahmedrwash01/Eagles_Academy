# 01 — Conventions

These rules apply to every endpoint, for the app and the dashboard.

## Base URLs

| Client | Base URL (example) |
|---|---|
| Mobile app | `https://api.nosour-academy.com/api/v1` |
| Dashboard | `https://api.nosour-academy.com/api/v1/admin` |

The app has the base URL in its build config. Paths in these docs are relative to the base URL.

## Authentication

- Bearer token in every request after login: `Authorization: Bearer <token>`.
- App tokens are long-lived (the app keeps the user signed in). Revoke them on logout, password change and account deletion.
- Dashboard tokens: separate guard, shorter lifetime (for example 12 h), and refresh on activity.
- `401` means the token is missing, expired or revoked. The app then signs the user out.

## Language

- Every request sends `Accept-Language: ar` or `Accept-Language: en` (the app default is `ar`).
- **All user-facing text is stored in both languages** (`title_ar`, `title_en`, …). The dashboard edits both. The **app API returns one resolved string in the requested language** (`"title": "..."`), never both.
- If the English text is empty, fall back to Arabic.
- Error `message` texts (validation, payment refusals) must also follow `Accept-Language`. The app shows them as they are.

## Response envelope

Success responses wrap the payload in `data`:

```json
{ "data": { ... } }
```

```json
{ "data": [ ... ] }
```

The app unwraps `data` automatically. For dashboard lists, add pagination next to it:

```json
{ "data": [ ... ], "meta": { "page": 1, "per_page": 20, "total": 221 } }
```

## Errors

| HTTP | When | Body | What the app does |
|---|---|---|---|
| `401` | Not signed in / token invalid | `{ "message": "..." }` | Signs out |
| `402` | Payment refused (card declined, wallet failed) | `{ "message": "The bank declined this card." }` | Shows `message` on the payment screen |
| `403` | Signed in but not allowed (role / permission / account not active) | `{ "message": "..." }` | Shows message |
| `404` | Not found | `{ "message": "..." }` | Shows "not found" state |
| `422` | Validation | see below | Shows the message, and each field error under its field |
| `5xx` | Server error | `{ "message": "..." }` | Shows a retry state |

Validation format (Laravel style; only the **first** message per field is shown):

```json
{
  "message": "This parent number is already registered",
  "errors": {
    "parent_phone": ["Already registered. Please sign in instead."]
  }
}
```

Field keys in `errors` must be the **same keys the app sent** (`parent_phone`, `player_name`, `age`, …).

## Data formats

| Type | Format | Example |
|---|---|---|
| IDs | Always strings in JSON (numbers are accepted, but strings are safer) | `"p-1"`, `"1532"` |
| Date-time | ISO 8601 **with offset**, academy time zone `Africa/Cairo` | `"2026-11-14T17:00:00+02:00"` |
| Date only | `yyyy-MM-dd` | `"2026-11-15"` |
| Money | Number in EGP, no currency symbol, no thousands separator | `850`, `2400` |
| Ratings | Number with one decimal, scale 1–10 | `8.2` |
| Enums | Lower-case English keys exactly as listed in each endpoint | `"monthly"`, `"midfielder"` |
| Phone | Egyptian mobile, 11 digits, no spaces | `"01001234567"` |
| Images | Absolute `https://` URL (CDN or storage). `null` when missing | `"https://cdn.../news/12.jpg"` |

All "today", "this month" and due-date calculations use **Africa/Cairo** time, not UTC.

The app converts date-times with an offset to the phone's local time. Don't send UTC times without an offset (`2026-11-14T15:00:00` would be read as 15:00 local).

## Files and uploads

- Uploads are `multipart/form-data` (registration health certificate and photo, dashboard images, receipts).
- Allowed: jpg, png, webp, pdf (pdf for certificates and receipts only). Max 5 MB.
- Store files privately. Health certificates and manual payment proofs are **private**: validate real MIME type (not extension only) and serve only to authorized dashboard users (`players` / `subs`) via protected routes or signed URLs.
- Public images (news, banners, trips, pitches) are served from a CDN in resized versions (for example 1200 px wide). The app downloads them at display size.

## Caching expectations

The app shows cached data immediately and refreshes in the background (pull to refresh forces a refresh). The backend should:

- Answer quickly (target < 300 ms for app GETs).
- Return fresh data right after a change made in the dashboard. Don't cache app responses for more than 60 s on the server side.

## Security

- Passwords hashed (bcrypt/argon2). Rate-limit `POST /auth/login`, `POST /auth/password/forgot`, `POST /auth/register`, and `POST /academy/complaints` per phone and per IP (`429`).
- Support `Idempotency-Key` header on `POST /payments`, `POST /private-bookings`, and `POST /academy/complaints` so mobile retries on weak networks never duplicate records.
- **Card data never touches this backend.** Card payments go through the payment gateway's hosted page or SDK (see `05-business-rules.md` → Payments).
- Every dashboard write is recorded in the audit log (who, what, when, before/after).
- A parent can only read their own players. A coach can only read the teams they coach. Check ownership on every `/players/{id}/...` and `/coach/...` call.
- Provide `GET /api/v1/health` (DB + queue check) for uptime monitoring.
