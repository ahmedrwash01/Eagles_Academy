<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Audiences;

use App\Modules\Notifications\Contracts\AudienceResolver;
use App\Modules\Notifications\DTOs\AudienceSpec;
use App\Modules\Notifications\DTOs\RecipientRef;
use App\Modules\Players\Models\Guardian;
use App\Modules\Players\Models\Player;

final class PlayersListAudienceResolver implements AudienceResolver
{
    public function type(): string
    {
        return 'players_list';
    }

    public function resolve(AudienceSpec $spec): array
    {
        $ids = array_values(array_unique(array_map('intval', (array) ($spec->ref['player_ids'] ?? []))));
        if ($ids === []) {
            return [];
        }

        $players = Player::withoutBranchScope()->whereIn('id', $ids)->get(['id', 'guardian_id']);
        $guardians = Guardian::query()->whereIn('id', $players->pluck('guardian_id')->filter()->unique())->get(['id', 'locale']);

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
        $ids = array_values(array_unique(array_map('intval', (array) ($spec->ref['player_ids'] ?? []))));
        if ($ids === []) {
            return 0;
        }

        $p = Player::withoutBranchScope()->whereIn('id', $ids)->count();
        $g = Player::withoutBranchScope()->whereIn('id', $ids)->whereNotNull('guardian_id')->distinct('guardian_id')->count('guardian_id');

        return $p + $g;
    }

    public function label(AudienceSpec $spec): array
    {
        return ['key' => 'notifications::messages.audience_labels.players_list', 'params' => ['count' => $this->count($spec)]];
    }
}
