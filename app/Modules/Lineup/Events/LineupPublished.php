<?php

declare(strict_types=1);

namespace App\Modules\Lineup\Events;

use Illuminate\Foundation\Events\Dispatchable;

final class LineupPublished
{
    use Dispatchable;

    public function __construct(public readonly int $fixtureId) {}
}
