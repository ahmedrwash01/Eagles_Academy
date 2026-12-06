<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Audiences;

use App\Modules\Notifications\Contracts\AudienceResolver;
use App\Modules\Notifications\DTOs\AudienceSpec;
use App\Modules\Notifications\DTOs\RecipientRef;
use App\Modules\Players\Models\Guardian;
use App\Modules\Players\Models\Player;

final class GuardiansOfPlayersResolver implements AudienceResolver
{
    public function type(): string
    {
        return 'guardians_of_players';
    }

    public function resolve(AudienceSpec $spec): array
    {
        $ids = array_values(array_unique(array_map('intval', (array) ($spec->ref['player_ids'] ?? []))));
        if ($ids === []) {
            return [];
        }

        $guardianIds = Player::withoutBranchScope()
            ->whereIn('id', $ids)
            ->whereNotNull('guardian_id')
            ->distinct()
            ->pluck('guardian_id');

        return Guardian::query()
            ->whereIn('id', $guardianIds)
            ->get(['id', 'locale'])
            ->map(static fn (Guardian $g): RecipientRef => new RecipientRef('guardian', $g->id, (string) ($g->locale ?? 'ar')))
            ->values()
            ->all();
    }

    public function count(AudienceSpec $spec): int
    {
        $ids = array_values(array_unique(array_map('intval', (array) ($spec->ref['player_ids'] ?? []))));
        if ($ids === []) {
            return 0;
        }

        return Player::withoutBranchScope()->whereIn('id', $ids)->whereNotNull('guardian_id')->distinct('guardian_id')->count('guardian_id');
    }

    public function label(AudienceSpec $spec): array
    {
        return ['key' => 'notifications::messages.audience_labels.parents', 'params' => ['count' => $this->count($spec)]];
    }
}
