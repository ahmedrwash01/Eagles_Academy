# Al-Nosour Academy — Backend Specification

Backend for the **Al-Nosour (Eagle's SC) football academy** system:

| Client | Who uses it | Status |
|---|---|---|
| **Mobile app** (Flutter, iOS + Android) | Parents, players, coaches | Built and tested against a mock backend. It already calls the endpoints in `02-mobile-app-api.md`. |
| **Admin dashboard** (web) | Owner, reception/accounts, content manager, coaches | **Built in Laravel Blade + Alpine.js (SSR)** (17 pages + manual payment accounts & proof review). `03-dashboard-api.md` serves as the functional & permission reference (or future SPA contract). |

**The one rule behind everything:** the app shows nothing that is hard-coded. Every price, text, picture, schedule, offer, banner and setting the app displays comes from this backend, and every one of them is edited from the dashboard. Everything users do in the app (register, pay, book, mark attendance, evaluate, complain) lands back in the dashboard.

## Files

| # | File | What it covers |
|---|---|---|
| 1 | [01-conventions.md](01-conventions.md) | Base URL, auth, languages, response envelope, error format, dates, money, files |
| 2 | [02-mobile-app-api.md](02-mobile-app-api.md) | **Exact contract of the mobile app.** Every endpoint, request and response, field by field. The JSON keys must match exactly |
| 3 | [03-dashboard-api.md](03-dashboard-api.md) | Admin endpoints, grouped by dashboard page, with the permission each needs |
| 4 | [04-data-model.md](04-data-model.md) | Tables, columns and relations |
| 5 | [05-business-rules.md](05-business-rules.md) | Subscriptions, activation, payments, POS and shifts, private bookings, attendance, evaluations, lineups, banners, permissions |
| 6 | [06-dashboard-statistics.md](06-dashboard-statistics.md) | How every number and chart on the dashboard is calculated |
| 7 | [07-notifications.md](07-notifications.md) | Push + in-app notifications: automatic triggers, manual sending, deep links |
| 8 | [08-delivery-plan.md](08-delivery-plan.md) | Build order, what the app side still wires up, acceptance checklist |

## Roles at a glance

- **Parent**: has one or more players (switches between them in the app). Pays, books, sees schedule, attendance, evaluations, news.
- **Player**: same screens as the parent, for one player only.
- **Coach**: own app area: today's sessions, attendance, monthly evaluations, match lineup.
- **Dashboard users**: created by the owner with a username and password. Each one sees **only the dashboard pages the owner switched on** for them. The **owner** sees everything and is the only one who manages users.

## Build order (short)

1. Conventions + Sanctum auth + `GET /app/config` + the parent home (the app can then run end to end on real data).
2. Subscriptions + manual payment accounts & proof upload (and optional online gateway) + activation.
3. Schedule, attendance, coach area, evaluations, lineup.
4. Academy content (news, trips, tournaments, banners, info pages, complaints).
5. Notifications (in-app + FCM push) and scheduled jobs.
6. Mobile integration QA, Postman/OpenAPI collection & staging seeder (Dashboard is already implemented in Laravel Blade SSR).

Details and the acceptance checklist are in `08-delivery-plan.md`.
