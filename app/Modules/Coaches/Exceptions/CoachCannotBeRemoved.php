<?php

declare(strict_types=1);

namespace App\Modules\Coaches\Exceptions;

use DomainException;

final class CoachCannotBeRemoved extends DomainException
{
    public static function leadsTeams(): self
    {
        return new self(__('coaches::messages.errors.leads_teams'));
    }

    public static function hasFutureSessions(): self
    {
        return new self(__('coaches::messages.errors.has_future_sessions'));
    }
}
