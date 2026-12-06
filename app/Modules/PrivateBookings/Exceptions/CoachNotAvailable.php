<?php

declare(strict_types=1);

namespace App\Modules\PrivateBookings\Exceptions;

use DomainException;

final class CoachNotAvailable extends DomainException
{
    /**
     * @param  list<string>  $messages
     */
    public function __construct(string $message, public readonly array $messages = [])
    {
        parent::__construct($message);
    }

    public static function onLeave(): self
    {
        return new self(__('private-bookings::messages.errors.coach_on_leave'));
    }

    public static function goalkeepersRequired(): self
    {
        return new self(__('private-bookings::messages.errors.goalkeepers_coach_required'));
    }

    /**
     * @param  list<string>  $messages
     */
    public static function conflicts(array $messages): self
    {
        return new self($messages[0] ?? __('private-bookings::messages.errors.coach_busy'), $messages);
    }
}
