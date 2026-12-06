<?php

declare(strict_types=1);

namespace App\Modules\Activity\Contracts;

use App\Modules\Activity\DTOs\ActivityDraft;

interface ActivityRule
{
    /** @return class-string */
    public function eventClass(): string;

    public function build(object $event): ?ActivityDraft;
}
