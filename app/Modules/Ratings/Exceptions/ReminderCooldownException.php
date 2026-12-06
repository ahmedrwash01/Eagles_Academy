<?php

declare(strict_types=1);

namespace App\Modules\Ratings\Exceptions;

use DomainException;

final class ReminderCooldownException extends DomainException
{
    public static function withinCooldown(): self
    {
        return new self(__('ratings::messages.errors.reminder_cooldown'));
    }
}
