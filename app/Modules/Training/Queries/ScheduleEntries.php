<?php

declare(strict_types=1);

namespace App\Modules\Training\Queries;

use App\Modules\Training\DTOs\ScheduleEntry;
use App\Modules\Training\Enums\ScheduleEntryKind;
use App\Modules\Training\Enums\SessionType;
use App\Modules\Training\Models\Fixture;
use App\Modules\Training\Models\TrainingSession;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

final class ScheduleEntries
{
    /**
     * @return Collection<int, ScheduleEntry>
     */
    public function between(
        CarbonInterface $from,
        CarbonInterface $to,
        ?int $pitchId = null,
        ?int $coachId = null,
    ): Collection {
        $fromImmutable = CarbonImmutable::instance($from);
        $toImmutable = CarbonImmutable::instance($to);

        $sessions = $this->fetchSessions($fromImmutable, $toImmutable, $pitchId, $coachId);
        $fixtures = $this->fetchFixtures($fromImmutable, $toImmutable, $pitchId, $coachId);

        return $sessions
            ->concat($fixtures)
            ->sortBy(static fn (ScheduleEntry $entry): int => $entry->startsAt->getTimestamp())
            ->values();
    }

    /**
     * @return Collection<int, ScheduleEntry>
     */
    private function fetchSessions(
        CarbonImmutable $from,
        CarbonImmutable $to,
        ?int $pitchId,
        ?int $coachId,
    ): Collection {
        $query = TrainingSession::query()
            ->notCancelled()
            ->with([
                'team:id,name_ar,name_en',
                'player:id,name',
                'coach:id,name',
                'pitch:id,name_ar,name_en',
            ])
            ->where('starts_at', '<=', $to)
            ->where('ends_at', '>', $from);

        if ($pitchId !== null) {
            $query->where('pitch_id', $pitchId);
        }

        if ($coachId !== null) {
            $query->where('coach_id', $coachId);
        }

        return $query->get()->map(function (TrainingSession $session): ScheduleEntry {
            $title = $session->type === SessionType::Private
                ? __('training::messages.entry_titles.private', ['name' => $session->player->name ?? ''])
                : ($session->team->name ?? __('training::messages.entry_kinds.training'));

            return new ScheduleEntry(
                kind: ScheduleEntryKind::fromSessionType($session->type),
                source: 'session',
                id: $session->id,
                startsAt: CarbonImmutable::instance($session->starts_at),
                endsAt: CarbonImmutable::instance($session->ends_at),
                title: $title,
                coachName: $session->coach->name ?? null,
                pitchName: $session->pitch->name ?? null,
                pitchId: $session->pitch_id,
                coachId: $session->coach_id,
                teamId: $session->team_id,
                playerId: $session->player_id,
                isCancelled: false,
                editUrl: route('schedule.sessions.edit', $session),
            );
        });
    }

    /**
     * @return Collection<int, ScheduleEntry>
     */
    private function fetchFixtures(
        CarbonImmutable $from,
        CarbonImmutable $to,
        ?int $pitchId,
        ?int $coachId,
    ): Collection {
        $query = Fixture::query()
            ->notCancelled()
            ->with([
                'team:id,coach_id,name_ar,name_en',
                'team.coach:id,name',
                'opponentTeam:id,name_ar,name_en',
                'pitch:id,name_ar,name_en',
            ])
            ->where('kickoff_at', '>=', $from->subHours(6))
            ->where('kickoff_at', '<=', $to);

        if ($pitchId !== null) {
            $query->where('pitch_id', $pitchId);
        }

        return $query->get()
            ->filter(static function (Fixture $fixture) use ($from, $coachId): bool {
                if (! $fixture->endsAt()->gt($from)) {
                    return false;
                }

                if ($coachId !== null && $fixture->team?->coach_id !== $coachId) {
                    return false;
                }

                return true;
            })
            ->map(function (Fixture $fixture): ScheduleEntry {
                $teamName = $fixture->team->name ?? '';
                $opponentName = $fixture->opponentLabel();

                return new ScheduleEntry(
                    kind: ScheduleEntryKind::Match,
                    source: 'fixture',
                    id: $fixture->id,
                    startsAt: CarbonImmutable::instance($fixture->kickoff_at),
                    endsAt: $fixture->endsAt(),
                    title: trim("{$teamName} × {$opponentName}"),
                    coachName: $fixture->team->coach->name ?? null,
                    pitchName: $fixture->pitch->name ?? $fixture->venue_note,
                    pitchId: $fixture->pitch_id,
                    coachId: $fixture->team?->coach_id,
                    teamId: $fixture->team_id,
                    playerId: null,
                    isCancelled: false,
                    editUrl: route('schedule.matches.edit', $fixture),
                );
            })
            ->values();
    }
}
