<?php

declare(strict_types=1);

namespace App\Modules\Attendance\Exceptions;

use DomainException;

final class AttendanceNotRecordable extends DomainException
{
    public static function notStarted(): self
    {
        return new self(__('attendance::messages.errors.not_started'));
    }

    public static function cancelled(): self
    {
        return new self(__('attendance::messages.errors.cancelled'));
    }

    public static function invalidPlayers(): self
    {
        return new self(__('attendance::messages.errors.invalid_players'));
    }
}
