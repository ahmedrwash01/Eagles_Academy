<?php

declare(strict_types=1);

namespace App\Modules\Coaches\Contracts;

use App\Modules\Coaches\Models\Coach;
use Illuminate\Support\Collection;

interface CoachCardMetric
{
    public function key(): string;

    public function labelKey(): string;

    public function order(): int;

    /**
     * @param  Collection<int, Coach>  $coaches
     * @return array<int, int|string>
     */
    public function resolve(Collection $coaches): array;
}
