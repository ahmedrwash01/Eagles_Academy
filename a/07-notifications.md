# 07 — Notifications

Every notification is:

1. **saved** for the recipient (shown in the app's Notifications page via `GET /notifications`, unread badge on the bell), and
2. **pushed** to the recipient's devices with Firebase Cloud Messaging (FCM), if they registered a device (`POST /devices`).

The text is sent in the recipient's language (the device language registered with the token, otherwise the account's last `Accept-Language`).

## Push payload (FCM)

```json
{
  "notification": { "title": "November subscription due in 3 days", "body": "Pay from the app to keep the account active." },
  "data": { "id": "nt-31", "type": "payment", "route": "/subscriptions", "player_id": "p-1" }
}
```

`data.route` opens that page when the notification is tapped. `player_id` (parents with several players) switches the app to that player first.

## Types (`type`) — they set the icon in the app

`payment` · `session` · `evaluation` · `attendance` · `trip` · `lineup` · `news` · `general`

## Routes the app can open (`route`)

| Route | Page | Who |
|---|---|---|
| `/home` | Home | parent/player |
| `/schedule` | Schedule & attendance | parent/player |
| `/subscriptions` | Subscriptions, offers, payment history | parent/player |
| `/offers` | Offers (inactive accounts) | inactive |
| `/performance` | Evaluations | parent/player |
| `/profile` | Player profile | parent/player |
| `/academy` | Academy tab | all |
| `/news` · `/news/{id}` | News list / one article | all |
| `/trips` · `/trips/{id}` | Trips / one trip | all |
| `/tournaments` | Tournaments | all |
| `/notifications` | Notifications | all |
| `/info/article/{slug}` | Article (`about`, `vision`, `goalkeepers`, `rules`, `terms`, `kit`) | all |
| `/info/achievements` · `/info/first-team` · `/info/pitches` · `/info/programs` · `/info/events` · `/info/contact` · `/info/social` · `/info/complaints` | Academy pages | all |
| `/info/partners/sponsor` · `/info/partners/partner` | Sponsors / partners | all |
| `/coach` · `/coach/attendance` · `/coach/evaluations` · `/coach/lineup` | Coach area | coach |

The same list applies to banner links of type `route`. A route the user's role can't open is redirected by the app to their home.

## Automatic notifications (`notification_rules`)

Each one can be switched on/off from **Notifications → Automatic notifications**. Timings are editable.

| Key | When | To | Type · route | Default text (EN) |
|---|---|---|---|---|
| `subscription_reminder` | N days before the due date (default 3) and on the due date, 09:00 | Parent | `payment` · `/subscriptions` | "{player}'s subscription is due on {date}" |
| `subscription_late` | Every 3 days while late, until paid or suspended | Parent | `payment` · `/subscriptions` | "{player}'s subscription is {n} days late" |
| `account_suspended` | On automatic suspension | Parent | `payment` · `/offers` | "{player}'s account is paused until the subscription is paid" |
| `session_reminder` | 2 h before each session | Player + parent | `session` · `/schedule` | "{title} today at {time} · {pitch}" |
| `session_changed` | A session is moved or cancelled | Team players + parents (+ coach) | `session` · `/schedule` | "{team} training moved to {time}" |
| `absence` | Attendance saved with `absent` | Parent | `attendance` · `/schedule` | "{player} was marked absent from {title} on {date}" |
| `evaluation_published` | Evaluation saved (visible) | Parent + player | `evaluation` · `/performance` | "New evaluation for {player}: {overall}/10" |
| `lineup_published` | Lineup published | Team players + parents | `lineup` · `/tournaments` | "The lineup for {match} is out" |
| `account_activated` | Account activated | Parent | `general` · `/home` | "{player}'s account is active. Welcome to Al-Nosour!" |
| `payment_receipt` | Any paid payment (app or POS) | Parent | `payment` · `/subscriptions` | "Payment received: {amount} EGP · {item}" |
| `private_scheduled` | Private sessions assigned | Parent + coach | `session` · `/schedule` (coach: `/coach`) | "Your private sessions with Coach {coach} start {date}" |
| `trip_opened` | Trip published with notify on | Parents | `trip` · `/trips/{id}` | "Registration is open: {trip}" |
| `news_published` | News published with notify on | All | `news` · `/news/{id}` | "{title}" |
| `event_reminder` | Day before a forum event | Parents | `general` · `/info/events` | "Tomorrow: {event} at {place}" |
| `complaint_reply` | Reply sent | Parent who complained | `general` · `/notifications` | "Reply to your complaint {ticket}: {message}" |
| `certificate_update` | Admin asks for a new health certificate | Parent | `general` · `/profile` | "Please upload a new health certificate for {player}" |
| `coach_attendance_missing` | 2 h after a session without attendance | Coach | `attendance` · `/coach/attendance` | "Attendance for {team} at {time} isn't recorded yet" |
| `coach_evaluations_due` | 3 days before the deadline, if any are due | Coach | `evaluation` · `/coach/evaluations` | "{n} evaluations due by the {day}th" |

Arabic texts are stored with the rule and edited from the dashboard. Placeholders in `{}` are filled at send time.

## Manual notifications (dashboard → Notifications)

- Audience: all · parents · players · coaches · one team · chosen players (and their parents) · late payers.
- Type (icon) and route (what opens on tap) are chosen by the sender.
- Send now or schedule. Scheduled ones go out from a job (every minute) and can be cancelled before sending.
- History shows each send with its recipient count and read %.

## Rules

- No pushes between 22:00 and 08:00 Cairo time except `session_changed` on the same day. Others wait until 08:00.
- Don't send the same rule to the same user twice for the same object (idempotency key = rule + object id + date).
- Keep notifications 60 days in the app list. Keep campaign stats for 1 year.
- `POST /notifications/read` sets `read_at`. A pushed notification opened from the system tray is also marked read.
- **Async queue & token hygiene:** Dispatch FCM pushes via Laravel Queue (`ShouldQueue`) so API responses stay `< 300 ms`. Automatically deactivate/delete device tokens when FCM returns `Unregistered` / invalid token errors.
