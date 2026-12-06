<?php

declare(strict_types=1);

namespace App\Modules\Lineup\Notifications;

use App\Modules\Lineup\Events\LineupPublished;
use App\Modules\Lineup\Models\FixtureLineupPlayer;
use App\Modules\Notifications\DTOs\AudienceSpec;
use App\Modules\Notifications\DTOs\NotificationDraft;
use App\Modules\Notifications\Enums\NotificationType;
use App\Modules\Notifications\Support\AbstractNotificationRule;
use App\Modules\Training\Models\Fixture;

final class LineupPublishedRule extends AbstractNotificationRule
{
    public function key(): string
    {
        return 'lineup';
    }

    public function group(): string
    {
        return 'primary';
    }

    public function order(): int
    {
        return 6;
    }

    public function type(): NotificationType
    {
        return NotificationType::Lineup;
    }

    public function events(): array
    {
        return [LineupPublished::class];
    }

    public function placeholders(): array
    {
        return ['team', 'opponent', 'date'];
    }

    public function defaultTarget(): array
    {
        return ['type' => 'app_screen', 'value' => 'schedule'];
    }

    public function build(object $event): ?NotificationDraft
    {
        /** @var LineupPublished $event */
        $fixture = Fixture::withoutBranchScope()->with('team:id,name_ar,name_en')->find($event->fixtureId);
        if ($fixture === null) {
            return null;
        }

        $playerIds = FixtureLineupPlayer::query()->where('fixture_id', $fixture->id)->pluck('player_id')->map(static fn ($id): int => (int) $id)->values()->all();
        if ($playerIds === []) {
            return null;
        }

        return new NotificationDraft(
            audience: new AudienceSpec('players_list', ['player_ids' => $playerIds], $fixture->branch_id),
            params: ['team' => $fixture->team->name ?? '', 'opponent' => $fixture->opponentLabel(), 'date' => $fixture->kickoff_at->format('Y-m-d H:i')],
            targetType: 'app_screen',
            targetValue: 'schedule',
            dedupeKey: "lineup:{$fixture->id}:v{$fixture->lineup_version}",
        );
    }
}
