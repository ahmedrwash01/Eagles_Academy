<?php

declare(strict_types=1);

namespace App\Modules\Academy\Exceptions;

use DomainException;

final class TeamCannotBeDeleted extends DomainException
{
    public static function hasPlayers(): self
    {
        return new self(__('academy::messages.errors.team_has_players'));
    }

    public static function hasFutureSessions(): self
    {
        return new self(__('academy::messages.errors.team_has_future_sessions'));
    }

    public static function hasFutureFixtures(): self
    {
        return new self(__('academy::messages.errors.team_has_future_fixtures'));
    }
}
