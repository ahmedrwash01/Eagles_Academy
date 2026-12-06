<?php

declare(strict_types=1);

namespace App\Modules\Training\Exceptions;

use DomainException;

final class ScheduleConflictException extends DomainException
{
    /**
     * @param  list<string>  $messages
     */
    public function __construct(public readonly array $messages)
    {
        parent::__construct($messages[0] ?? __('training::messages.conflicts.generic'));
    }
}
