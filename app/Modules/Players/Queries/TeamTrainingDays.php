<?php

declare(strict_types=1);

namespace App\Modules\Players\Queries;

use App\Modules\Shared\Support\Locale;
use App\Modules\Training\Enums\SessionType;
use App\Modules\Training\Models\TrainingSession;
use Carbon\CarbonImmutable;

final class TeamTrainingDays
{
    /**
     * @param  list<int>  $teamIds
     * @return array<int, array{days: list<string>, time: ?string}>
     */
    public function forTeams(array $teamIds): array
    {
        if ($teamIds === []) {
            return [];
        }

        $now = CarbonImmutable::now();
        $rows = TrainingSession::query()
            ->notCancelled()
            ->whereIn('team_id', $teamIds)
            ->where('type', SessionType::Team)
            ->whereBetween('starts_at', [$now->startOfDay(), $now->addDays(14)->endOfDay()])
            ->orderBy('starts_at')
            ->get(['team_id', 'starts_at']);

        $locale = Locale::current();
        $grouped = [];

        foreach ($rows as $row) {
            if ($row->team_id === null) {
                continue;
            }

            $dayName = CarbonImmutable::instance($row->starts_at)->locale($locale)->dayName;
            $time = $row->starts_at->format('H:i');

            $grouped[$row->team_id] ??= ['days' => [], 'time' => $time];
            if (! in_array($dayName, $grouped[$row->team_id]['days'], true)) {
                $grouped[$row->team_id]['days'][] = $dayName;
            }
        }

        return $grouped;
    }

    /**
     * @param  array{days: list<string>, time: ?string}|null  $schedule
     */
    public static function format(?array $schedule): string
    {
        if ($schedule === null || $schedule['days'] === []) {
            return __('players::messages.training_not_set');
        }

        $days = implode(' · ', $schedule['days']);

        return $schedule['time'] !== null
            ? "{$days} ({$schedule['time']})"
            : $days;
    }
}
