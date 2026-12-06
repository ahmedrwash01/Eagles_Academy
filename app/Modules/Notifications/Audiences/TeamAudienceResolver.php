<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Audiences;

use App\Modules\Academy\Models\Team;
use App\Modules\Notifications\Contracts\AudienceResolver;
use App\Modules\Notifications\DTOs\AudienceSpec;
use App\Modules\Notifications\DTOs\RecipientRef;
use App\Modules\Players\Enums\PlayerStatus;
use App\Modules\Players\Models\Guardian;
use App\Modules\Players\Models\Player;

final class TeamAudienceResolver implements AudienceResolver
{
    public function type(): string
    {
        return 'team';
    }

    public function resolve(AudienceSpec $spec): array
    {
        $teamId = (int) ($spec->ref['team_id'] ?? 0);
        if ($teamId <= 0) {
            return [];
        }

        $players = Player::withoutBranchScope()
            ->where('team_id', $teamId)
            ->where('status', PlayerStatus::Active->value)
            ->get(['id', 'guardian_id']);

        $guardians = Guardian::query()
            ->whereIn('id', $players->pluck('guardian_id')->filter()->unique())
            ->get(['id', 'locale']);

        $refs = [];
        foreach ($players as $p) {
            $refs[] = new RecipientRef('player', $p->id, 'ar');
        }
        foreach ($guardians as $g) {
            $refs[] = new RecipientRef('guardian', $g->id, (string) ($g->locale ?? 'ar'));
        }

        return $refs;
    }

    public function count(AudienceSpec $spec): int
    {
        $teamId = (int) ($spec->ref['team_id'] ?? 0);
        if ($teamId <= 0) {
            return 0;
        }

        $players = Player::withoutBranchScope()->where('team_id', $teamId)->where('status', PlayerStatus::Active->value)->count();
        $guardians = Player::withoutBranchScope()->where('team_id', $teamId)->where('status', PlayerStatus::Active->value)->whereNotNull('guardian_id')->distinct('guardian_id')->count('guardian_id');

        return $players + $guardians;
    }

    public function label(AudienceSpec $spec): array
    {
        $team = Team::withoutBranchScope()->find((int) ($spec->ref['team_id'] ?? 0));

        return [
            'key' => 'notifications::messages.audience_labels.team',
            'params' => ['team' => $team !== null ? $team->name : '', 'count' => $this->count($spec)],
        ];
    }
}
