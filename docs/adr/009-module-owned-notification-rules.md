# ADR-009: Module-Owned Notification Rules

- **Context**: Automatic notifications are triggered by domain events across Players, Billing, Attendance, Complaints, Content, Lineup, PrivateBookings, POS, Training, and Trips.
- **Decision**: Keep each `AutomaticNotification` rule class in its owning domain module and tag it under `notifications.rules`.
- **Consequences**: Domain modules own their message templates, placeholders, and deduplication keys while `Notifications` handles dispatch and inbox storage.
