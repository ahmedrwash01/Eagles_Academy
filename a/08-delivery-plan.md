# 08 — Delivery Plan & Acceptance

## What the backend delivers

1. A **staging** server with HTTPS and the base URLs from `01-conventions.md`.
2. A **Postman collection** (or OpenAPI file) with every endpoint of `02` and `03`, with example responses.
3. **Seed data** matching the examples in these docs: 1 branch, ~6 teams, 6 coaches, ~20 players across 10 parents (at least one parent with 2 players), a month of sessions with attendance, evaluations for 2–3 months, prices, 2 private offers, 2 trips, 4 news items, 2 competitions with results, 3 banners, all academy pages, 4 dashboard users (owner, reception, accountant, content).
4. **Test accounts:** parent, player, coach, inactive parent, suspended parent, and one dashboard user per preset.
5. Manual payment accounts & proof review flow (and optional Paymob/Fawry sandbox mode with test cards if Phase 2 online gateway is enabled).
6. FCM server key configured for the app's Firebase project.

## Phases

| Phase | Backend | App side (switches from mock to real) | Dashboard |
|---|---|---|---|
| 1 | Conventions, auth (login, register, me, logout, forgot/reset), `app/config`, parent home | Real base URL, `/auth/me` on start, config-driven branches/ages/kit sizes/welcome/values | Login, Users & permissions, Settings |
| 2 | Subscriptions, prices & rules, payments + gateway + webhook, activation, periods & daily jobs | Gateway checkout page instead of the in-app card form | Subscriptions, Players (activation), Player profile |
| 3 | Schedule, attendance, coach area, evaluations + criteria, lineup | Evaluation criteria from config, `excused` attendance | Schedule & pitches, Attendance & evaluations, Lineup, Coaches & teams |
| 4 | News, trips, tournaments, academy pages, complaints, banners (+ click tracking) | Banner click tracking, tournaments for the selected player | Content, Academy pages, Banners |
| 5 | Notifications: list, read, devices, push, automatic rules, scheduled sends | FCM push + device registration + tap routing | Notifications |
| 6 | Private bookings, POS, shifts, inventory, finance ledger, expense categories, statistics | Private booking request form (preferred times, address) | Private bookings, POS, Shift & inventory, Income & expenses, Overview |

Phase 1 alone lets the app run on real data end to end. Each next phase replaces mock data screen by screen.

## Decisions needed from the academy / owner

| Topic | Options | Recommendation |
|---|---|---|
| Parent password at registration | (a) SMS one-time password after registering · (b) password field in the register form | **(b) Adopted:** simpler, no SMS cost per registration. The app adds the `password` field |
| Payment flow | Manual accounts + proof upload · Online gateway (Paymob / Fawry Pay / Kashier) | **Manual accounts + proof upload** is live in the dashboard first; online gateway can be added as Phase 2 |
| SMS provider (forgot password, coach/parent temporary passwords) | Any Egyptian provider | Needed in phase 1 |
| Due-date mode | Fixed day (15th) · from join date | Fixed day: one collection cycle for reception |
| Season start | 1 September | |

## App-side changes (done by the app developer, listed so the backend matches them)

- Read everything in `GET /app/config` instead of the current built-in values.
- Call `GET /auth/me` on launch and after returning from payment.
- Forgot/reset password screens (the login screen already has the link).
- Register: password field (if option b).
- Card/wallet payments open the gateway page from the `POST /payments` response.
- Private package purchase: collect preferred days, time and address → `POST /private-bookings`, then pay.
- Attendance: show `excused`.
- Push notifications (FCM), device registration, open `route` on tap.
- Banner click tracking, news view tracking.
- Tournaments: send `?player_id=` for parents with players in different teams.

## Acceptance checklist

**Contract**
- [ ] Every endpoint in `02` returns exactly the documented keys, types and enum values (run the app against staging: no parsing errors).
- [ ] `Accept-Language: en` returns English texts and English error messages, and `ar` returns Arabic.
- [ ] Errors follow the documented codes. `422` field keys match the sent keys.
- [ ] Date-times carry the `+02:00` offset and "today" is Cairo's today after 22:00 UTC.

**Security**
- [ ] A parent can't read another parent's player (`403`). A coach can't read other coaches' sessions.
- [ ] A dashboard user without a page key gets `403` on every endpoint of that page, and doesn't see it in the menu or in Overview cards.
- [ ] No card number ever reaches the API (check logs). Webhooks verify signatures and are idempotent.
- [ ] The server reprices every payment and POS line.

**Flows (end to end, app + dashboard)**
- [ ] Register in the app → appears on Overview with the certificate → submit manual transfer + upload proof → appears in Subscriptions proof review → reception confirms → account active automatically & receipt generated.
- [ ] Register → pay cash at reception from POS → account active, receipt in the app history.
- [ ] Leave a subscription unpaid → late after 7 days (reminders) → suspended after 14 → pay → active again.
- [ ] Two players of one parent → the second gets the sibling price in the app and at the POS.
- [ ] Buy a private package in the app → booking waits for a coach → assign a coach with a clashing time (refused) → assign valid times → sessions in the player's and coach's schedules + notification.
- [ ] Coach marks a player absent → the parent gets the absence notification → admin changes it to excused.
- [ ] Coach submits an evaluation → visible in the app with trend → appears in the dashboard table.
- [ ] Coach publishes a lineup with "coach publishes himself" off → stays a draft until the admin publishes.
- [ ] Create a banner scheduled for tomorrow → not in the app today, shown tomorrow, hidden after `ends_at` → views/clicks counted.
- [ ] Add an expense category by hand → pick it in "new expense" → it shows in the expenses chart → delete it while used → archived, old expenses kept.
- [ ] Open a POS shift → sell subscription + kit (size) with kit handed over → refund one line with approval → close the shift with a shortage → all of it matches Income & expenses.
- [ ] Edit any text/price/image in the dashboard → the app shows it after a pull to refresh.
