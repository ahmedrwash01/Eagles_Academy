<?php

declare(strict_types=1);

namespace App\Modules\Coaches\Services;

use App\Modules\Coaches\Contracts\CoachCardMetric;
use App\Modules\Coaches\Contracts\LinkableCoachCardMetric;
use App\Modules\Coaches\Models\Coach;
use Illuminate\Support\Collection;

final class CoachMetricRegistry
{
    /** @var Collection<int, CoachCardMetric> */
    private Collection $metrics;

    /**
     * @param  iterable<CoachCardMetric>  $metrics
     */
    public function __construct(iterable $metrics)
    {
        $this->metrics = collect($metrics)
            ->sortBy(fn (CoachCardMetric $metric): int => $metric->order())
            ->values();
    }

    /**
     * @return Collection<int, CoachCardMetric>
     */
    public function all(): Collection
    {
        return $this->metrics;
    }

    /**
     * @param  Collection<int, Coach>  $coaches
     * @return array<int, list<array{key: string, labelKey: string, value: int|string, url: ?string}>>
     */
    public function resolveFor(Collection $coaches): array
    {
        if ($coaches->isEmpty()) {
            return [];
        }

        $perCoach = [];
        foreach ($coaches as $coach) {
            $perCoach[$coach->id] = [];
        }

        foreach ($this->metrics as $metric) {
            $values = $metric->resolve($coaches);

            foreach ($coaches as $coach) {
                $perCoach[$coach->id][] = [
                    'key' => $metric->key(),
                    'labelKey' => $metric->labelKey(),
                    'value' => $values[$coach->id] ?? 0,
                    'url' => $metric instanceof LinkableCoachCardMetric ? $metric->url($coach) : null,
                ];
            }
        }

        return $perCoach;
    }
}
