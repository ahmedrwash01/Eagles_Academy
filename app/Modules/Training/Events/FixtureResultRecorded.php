<?php

declare(strict_types=1);

namespace App\Modules\Training\Events;

use Illuminate\Foundation\Events\Dispatchable;

final class FixtureResultRecorded
{
    use Dispatchable;

    public function __construct(
        public readonly int $fixtureId,
        public readonly ?int $competitionId,
    ) {}
}
