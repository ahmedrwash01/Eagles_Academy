<?php

declare(strict_types=1);

namespace App\Modules\PrivateBookings\Exceptions;

use DomainException;

final class BookingNotConfirmable extends DomainException
{
    /**
     * @param  list<string>  $messages
     */
    public function __construct(string $message, public readonly array $messages = [])
    {
        parent::__construct($message);
    }

    public static function notPending(): self
    {
        return new self(__('private-bookings::messages.errors.not_pending'));
    }

    public static function wrongSlotCount(): self
    {
        return new self(__('private-bookings::messages.errors.wrong_slot_count'));
    }

    public static function slotInPast(): self
    {
        return new self(__('private-bookings::messages.errors.slot_in_past'));
    }

    public static function pitchRequired(): self
    {
        return new self(__('private-bookings::messages.errors.pitch_required'));
    }

    public static function paymentNotConfirmed(): self
    {
        return new self(__('private-bookings::messages.errors.payment_not_confirmed'));
    }

    /**
     * @param  list<string>  $messages
     */
    public static function conflicts(array $messages): self
    {
        return new self($messages[0] ?? __('private-bookings::messages.errors.slot_conflict'), $messages);
    }
}
