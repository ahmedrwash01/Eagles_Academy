# Artisan Commands & Schedule

All 14 application commands are listed below and guarded by `tests/Architecture/DriftGuardsTest.php`.

| Command | Schedule | Purpose | Idempotent | If Stopped |
|---|---|---|---|---|
| `access:make-owner {username}` | Manual | Promote an existing user to `is_owner = true` | Yes | Only affects manual owner recovery |
| `app:health` | Manual / Monitor | Check DB, cache, storage, failed jobs, overdue notifications, FCM | Yes | Monitoring loses CLI health checks |
| `activity:prune` | Monthly (`0 0 1 * *`) | Delete `activity_entries` older than `activity_retention_months` | Yes | Activity table grows indefinitely |
| `attendance:send-reminders` | Every 15 min (`*/15 * * * *`) | Dispatch `AttendanceRecordingOverdue` once per overdue session/fixture | Yes (deduped) | Coaches are not reminded of unrecorded attendance |
| `billing:end-freezes` | Daily `00:10` | End expired freezes and extend subscription `period_end` / `due_on` | Yes | Frozen subscriptions stay paused past `ends_on` |
| `billing:generate-renewals` | Daily `02:00` | Generate next-period `Subscription` rows ahead of expiry | Yes | Renewal rows are not pre-generated |
| `billing:suspend-overdue` | Daily `03:00` | Auto-suspend players past `grace_days` + `auto_suspend_days` | Yes | Overdue players remain active |
| `billing:send-due-reminders` | Daily `09:00` | Dispatch `SubscriptionDueSoon` before/on `due_on` | Yes (deduped) | Guardians miss due reminders |
| `notifications:late-payment-reminders` | Daily `10:00` | Dispatch `LateSubscriptionReminderDue` for overdue accounts | Yes (deduped) | Guardians miss late-payment reminders |
| `billing:expire-payments` | Hourly (`0 * * * *`) | Expire pending Fawry/online payments past `expires_at` | Yes | Stale pending payments remain open |
| `content:publish-scheduled` | Every minute (`* * * * *`) | Publish scheduled `NewsPost` rows whose `published_at <= now()` | Yes | Scheduled news stays unpublished |
| `notifications:send-scheduled` | Every minute (`* * * * *`) | Send scheduled `AppNotification` rows whose `scheduled_at <= now()` | Yes | Scheduled notifications wait in queue |
| `notifications:training-reminders` | Every 5 min (`*/5 * * * *`) | Dispatch `TrainingReminderDue` before upcoming sessions | Yes (deduped) | Players/coaches miss pre-training reminders |
| `content:open-trip-registrations` | Every minute (`* * * * *`) | Open trips reaching `registration_opens_at` and dispatch `TripRegistrationOpened` | Yes | Scheduled trips do not auto-open |
