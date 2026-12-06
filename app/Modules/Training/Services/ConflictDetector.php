<?php

declare(strict_types=1);

namespace App\Modules\Training\Services;

use App\Modules\Players\Models\Player;
use App\Modules\Training\DTOs\ScheduleEntry;
use App\Modules\Training\Queries\ScheduleEntries;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

final class ConflictDetector
{
    public function __construct(private readonly ScheduleEntries $entries) {}

    /**
     * @return list<array{type: string, entry: ScheduleEntry, message: string}>
     */
    public function detect(
        CarbonInterface $startsAt,
        CarbonInterface $endsAt,
        ?int $pitchId,
        ?int $coachId,
        ?int $playerId = null,
        ?int $ignoreSessionId = null,
        ?int $ignoreFixtureId = null,
    ): array {
        $start = CarbonImmutable::instance($startsAt);
        $end = CarbonImmutable::instance($endsAt);
        $playerTeamId = $playerId !== null ? Player::query()->whereKey($playerId)->value('team_id') : null;

        $candidates = $this->entries->between($start->subHours(6), $end->addHours(6));
        $conflicts = [];

        foreach ($candidates as $entry) {
            if ($this->isIgnored($entry, $ignoreSessionId, $ignoreFixtureId)) {
                continue;
            }

            if (! ($start->lt($entry->endsAt) && $end->gt($entry->startsAt))) {
                continue;
            }

            foreach ($this->matchReasons($entry, $pitchId, $coachId, $playerId, $playerTeamId) as $type) {
                $conflicts[] = [
                    'type' => $type,
                    'entry' => $entry,
                    'message' => $this->formatMessage($type, $entry),
                ];
            }
        }

        return $conflicts;
    }

    private function isIgnored(ScheduleEntry $entry, ?int $ignoreSessionId, ?int $ignoreFixtureId): bool
    {
        if ($entry->source === 'session' && $ignoreSessionId !== null && $entry->id === $ignoreSessionId) {
            return true;
        }

        return $entry->source === 'fixture' && $ignoreFixtureId !== null && $entry->id === $ignoreFixtureId;
    }

    /**
     * @return list<string>
     */
    private function matchReasons(
        ScheduleEntry $entry,
        ?int $pitchId,
        ?int $coachId,
        ?int $playerId,
        mixed $playerTeamId,
    ): array {
        $reasons = [];

        if ($pitchId !== null && $entry->pitchId === $pitchId) {
            $reasons[] = 'pitch';
        }

        if ($coachId !== null && $entry->coachId === $coachId) {
            $reasons[] = 'coach';
        }

        if ($playerId !== null && (
            $entry->playerId === $playerId
            || ($playerTeamId !== null && $entry->teamId === (int) $playerTeamId)
        )) {
            $reasons[] = 'player';
        }

        return $reasons;
    }

    private function formatMessage(string $type, ScheduleEntry $entry): string
    {
        return __("training::messages.conflicts.{$type}", [
            'title' => $entry->title,
            'time' => $entry->startsAt->format('Y-m-d H:i').'–'.$entry->endsAt->format('H:i'),
            'place' => $entry->pitchName ?? '—',
        ]);
    }
}
