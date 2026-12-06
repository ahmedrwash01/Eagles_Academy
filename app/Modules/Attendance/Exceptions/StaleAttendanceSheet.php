<?php

declare(strict_types=1);

namespace App\Modules\Attendance\Exceptions;

use DomainException;

final class StaleAttendanceSheet extends DomainException
{
    public function __construct(string $editorName)
    {
        parent::__construct(__('attendance::messages.errors.stale_sheet', ['name' => $editorName]));
    }
}
