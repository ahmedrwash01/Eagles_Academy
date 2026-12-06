<?php

declare(strict_types=1);

namespace App\Modules\Pos\Exceptions;

use DomainException;

final class NoOpenShift extends DomainException
{
    public static function create(): self
    {
        return new self(__('pos::messages.errors.no_open_shift'));
    }
}
