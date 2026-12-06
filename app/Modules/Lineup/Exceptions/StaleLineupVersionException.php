<?php

declare(strict_types=1);

namespace App\Modules\Lineup\Exceptions;

use DomainException;

final class StaleLineupVersionException extends DomainException
{
    public function __construct(string $updaterName, string $viaLabel)
    {
        parent::__construct(__('lineup::messages.errors.stale_version', [
            'name' => $updaterName,
            'via' => $viaLabel,
        ]));
    }
}
