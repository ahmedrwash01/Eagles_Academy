<?php

declare(strict_types=1);

namespace App\Modules\PrivateBookings\Notifications;

use App\Modules\Notifications\DTOs\AudienceSpec;
use App\Modules\Notifications\DTOs\NotificationDraft;
use App\Modules\Notifications\Enums\NotificationType;
use App\Modules\Notifications\Support\AbstractNotificationRule;
use App\Modules\PrivateBookings\Events\PrivateBookingConfirmed;
use App\Modules\PrivateBookings\Models\PrivateBooking;

final class BookingConfirmedRule extends AbstractNotificationRule
{
    public function key(): string
    {
        return 'booking_confirmed';
    }

    public function group(): string
    {
        return 'operational';
    }

    public function order(): int
    {
        return 18;
    }

    public function type(): NotificationType
    {
        return NotificationType::Booking;
    }

    public function events(): array
    {
        return [PrivateBookingConfirmed::class];
    }

    public function placeholders(): array
    {
        return ['player', 'coach'];
    }

    public function build(object $event): ?NotificationDraft
    {
        /** @var PrivateBookingConfirmed $event */
        $booking = PrivateBooking::withoutBranchScope()->with(['player:id,name', 'coach:id,name_ar,name_en'])->find($event->bookingId);
        if ($booking === null) {
            return null;
        }

        return new NotificationDraft(
            audience: new AudienceSpec('guardians_of_players', ['player_ids' => [$booking->player_id]], $booking->branch_id),
            params: ['player' => $booking->player->name ?? '', 'coach' => $booking->coach->name ?? ''],
            targetType: 'app_screen',
            targetValue: 'private_training',
            dedupeKey: "booking_confirmed:{$booking->id}",
        );
    }
}
