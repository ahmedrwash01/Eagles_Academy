# Domain Events

Every event class under `app/Modules/*/Events/` is listed below and verified by `tests/Architecture/DriftGuardsTest.php`.

| Module | Event | Payload | Dispatched By | Consumers / Listeners |
|---|---|---|---|---|
| `Access` | `UserCreated` | `int $userId` | `CreateUser` | `UserCreatedActivityRule` |
| `Access` | `UserPagesChanged` | `int $userId` | `SyncUserPages` | `UserPagesChangedActivityRule` |
| `Access` | `UserPasswordReset` | `int $userId` | `ResetUserPassword` | `UserPasswordResetActivityRule` |
| `Access` | `UserReactivated` | `int $userId` | `ReactivateUser` | `UserReactivatedActivityRule` |
| `Access` | `UserSuspended` | `int $userId` | `SuspendUser` | `UserSuspendedActivityRule` |
| `Attendance` | `AttendanceRecordingOverdue` | `int $entryId, string $entryType, int $branchId, int $teamId, ?int $coachId, string $startsAt` | `SendAttendanceRemindersCommand` | `AttendanceOverdueRule` |
| `Attendance` | `PlayerMarkedAbsent` | `int $playerId, int $sheetId, int $entryId, string $entryType, string $date` | `SaveAttendanceSheet` | `AbsenceRule` |
| `Billing` | `LateSubscriptionReminderDue` | `int $subscriptionId, int $playerId, int $branchId, string $amount, string $dueOn` | `LatePaymentRemindersCommand` | `PaymentLateRule` |
| `Billing` | `PaymentConfirmed` | `int $paymentId, int $branchId, ?int $playerId, string $purpose, bool $playerActivated` | `ConfirmPayment` | `PaymentConfirmedActivityRule` |
| `Billing` | `SubscriptionDueSoon` | `int $subscriptionId, int $playerId, int $branchId, string $dueOn, int $daysRemaining` | `DueRemindersCommand` | `SubscriptionDueRule` |
| `Billing` | `SubscriptionFrozen` | `int $freezeId, int $subscriptionId, int $playerId, string $reason, string $endsOn` | `FreezeSubscription` | `SubscriptionFrozenRule`, `SubscriptionFrozenActivityRule` |
| `Billing` | `SubscriptionReminderRequested` | `Subscription $subscription, int $userId` | `RemindSubscription` | Manual reminder tracking |
| `Billing` | `SubscriptionUnfrozen` | `int $freezeId, int $subscriptionId, int $playerId` | `EndFreezesCommand` | `SubscriptionUnfrozenRule` |
| `Complaints` | `ComplaintCreated` | `int $complaintId, int $branchId, string $reference, ?int $guardianId` | `CreateComplaint` | — |
| `Complaints` | `ComplaintReplied` | `int $complaintId, string $reference, ?int $guardianId, int $replyId` | `ReplyToComplaint` | `ComplaintReplyRule`, `ComplaintRepliedActivityRule` |
| `Content` | `NewsPublished` | `int $postId, string $category` | `SaveNewsPost`, `PublishScheduledNewsCommand` | `NewsPublishedRule`, `NewsPublishedActivityRule` |
| `Forum` | `ForumEventPublished` | `int $eventId, int $branchId` | `SaveForumEvent` | — |
| `Lineup` | `LineupPublished` | `int $fixtureId` | `SaveLineup` | `LineupPublishedRule`, `LineupPublishedActivityRule` |
| `Players` | `HealthCertificateUpdateRequested` | `Player $player, ?int $requestedBy` | `RequestHealthCertificateUpdate` | `HealthCertificateRule` |
| `Players` | `PlayerActivated` | `Player $player` | `ActivatePlayer` | `CreateKitDeliveries`, `RecordJoinedTransfer`, `PlayerActivatedRule`, `PlayerActivatedActivityRule` |
| `Players` | `PlayerReactivated` | `Player $player` | `ReactivatePlayer` | `PlayerReactivatedRule`, `PlayerReactivatedActivityRule` |
| `Players` | `PlayerRejected` | `Player $player` | `RejectPlayer` | `PlayerRejectedRule`, `PlayerRejectedActivityRule` |
| `Players` | `PlayerSuspended` | `Player $player` | `SuspendPlayer` | `PlayerSuspendedRule`, `PlayerSuspendedActivityRule` |
| `Pos` | `PosInvoicePaid` | `int $invoiceId, int $branchId, int $shiftId, string $total` | `CompleteSale` | `PaymentReceiptRule`, `PosInvoicePaidActivityRule` |
| `Pos` | `PosInvoiceReturned` | `int $invoiceId, int $branchId, int $returnShiftId, string $total` | `ReturnInvoice` | `PosInvoiceReturnedActivityRule` |
| `Pos` | `PosShiftClosed` | `int $shiftId, int $branchId, string $expectedCash, string $countedCash, string $difference` | `CloseShift` | `PosShiftClosedActivityRule` |
| `PrivateBookings` | `PrivateBookingCancelled` | `int $bookingId, ?int $coachId, string $reason` | `CancelPrivateBooking` | `BookingCancelledRule` |
| `PrivateBookings` | `PrivateBookingCoachChanged` | `int $bookingId, ?int $oldCoachId, int $newCoachId` | `ChangeBookingCoach` | `BookingCoachChangedRule` |
| `PrivateBookings` | `PrivateBookingConfirmed` | `int $bookingId, int $coachId, array $sessionIds` | `ConfirmPrivateBooking` | `BookingConfirmedRule`, `PrivateBookingConfirmedActivityRule` |
| `PrivateBookings` | `PrivateBookingRequested` | `int $bookingId, int $branchId, int $playerId` | `CreatePrivateBooking` | — |
| `Ratings` | `RatingPublished` | `int $ratingId, int $playerId, int $month, int $year` | `PublishRating`, `PublishAllMonthRatings` | — |
| `Ratings` | `RatingReminderRequested` | `int $coachId, int $branchId, int $month, int $year` | `SendRatingReminder` | — |
| `Settings` | `SettingsUpdated` | `array $changedKeys` | `UpdateAcademySettings`, `UpdateAppSettings`, `SaveBranch`, `ToggleBranch` | `SettingsUpdatedActivityRule` |
| `Training` | `FixtureResultRecorded` | `int $fixtureId, ?int $competitionId` | `RecordFixtureResult` | `SyncStandingsOnFixtureResult` |
| `Training` | `ScheduleEntryCancelled` | `string $entryType, int $entryId, int $branchId, int $teamId, string $startsAt` | `CancelTrainingSession`, `CancelFixture` | — |
| `Training` | `ScheduleEntryRescheduled` | `string $entryType, int $entryId, int $branchId, int $teamId, string $oldStartsAt, string $newStartsAt` | `UpdateTrainingSession`, `UpdateFixture` | — |
| `Training` | `ScheduleEntryScheduled` | `string $entryType, int $entryId, int $branchId, int $teamId, string $startsAt` | `CreateTrainingSession`, `CreateFixture` | — |
| `Training` | `TrainingReminderDue` | `string $entryType, int $entryId, int $branchId, int $teamId, string $startsAt` | `TrainingRemindersCommand` | `TrainingReminderRule` |
| `Trips` | `TripCancelled` | `int $tripId, array $playerIds` | `CancelTrip` | `TripCancelledRule`, `TripCancelledActivityRule` |
| `Trips` | `TripRegistrationOpened` | `int $tripId, int $seatsTotal, string $price` | `SaveTrip`, `OpenTripRegistrationsCommand` | `TripOpenRule` |
