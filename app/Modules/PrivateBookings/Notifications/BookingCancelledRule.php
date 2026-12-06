<?php

declare(strict_types=1);

namespace App\Modules\PrivateBookings\Notifications;

use App\Modules\Notifications\DTOs\AudienceSpec;
use App\Modules\Notifications\DTOs\NotificationDraft;
use App\Modules\Notifications\Enums\NotificationType;
use App\Modules\Notifications\Support\AbstractNotificationRule;
use App\Modules\PrivateBookings\Events\PrivateBookingCancelled;
use App\Modules\PrivateBookings\Models\PrivateBooking;

final class BookingCancelledRule extends AbstractNotificationRule
{
    public function key(): string
    {
        return 'booking_cancelled';
    }

    public function group(): string
    {
        return 'operational';
    }

    public function order(): int
    {
        return 20;
    }

    public function type(): NotificationType
    {
        return NotificationType::Booking;
    }

    public function events(): array
    {
        return [PrivateBookingCancelled::class];
    }

    public function placeholders(): array
    {
        return ['player'];
    }

    public function build(object $event): ?NotificationDraft
    {
        /** @var PrivateBookingCancelled $event */
        $booking = PrivateBooking::withoutBranchScope()->with('player:id,name')->find($event->bookingId);
        if ($booking === null) {
            return null;
        }

        return new NotificationDraft(
            audience: new AudienceSpec('guardians_of_players', ['player_ids' => [$booking->player_id]], $booking->branch_id),
            params: ['player' => $booking->player->name ?? ''],
            dedupeKey: "booking_cancelled:{$booking->id}",
        );
    }
}
