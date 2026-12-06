<?php

declare(strict_types=1);

namespace App\Modules\Training\Exceptions;

use DomainException;

final class PitchCannotBeDeleted extends DomainException
{
    public static function hasFutureEntries(): self
    {
        return new self(__('training::messages.errors.pitch_has_future_entries'));
    }
}
