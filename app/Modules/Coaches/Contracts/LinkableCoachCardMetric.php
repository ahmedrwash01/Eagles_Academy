<?php

declare(strict_types=1);

namespace App\Modules\Coaches\Contracts;

use App\Modules\Coaches\Models\Coach;

interface LinkableCoachCardMetric extends CoachCardMetric
{
    public function url(Coach $coach): ?string;
}
