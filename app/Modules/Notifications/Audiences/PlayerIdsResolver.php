<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Audiences;

use App\Modules\Notifications\Contracts\AudienceResolver;
use App\Modules\Notifications\DTOs\AudienceSpec;
use App\Modules\Notifications\DTOs\RecipientRef;

final class PlayerIdsResolver implements AudienceResolver
{
    public function type(): string
    {
        return 'player_ids';
    }

    public function resolve(AudienceSpec $spec): array
    {
        $ids = array_values(array_unique(array_map('intval', (array) ($spec->ref['player_ids'] ?? []))));

        return array_map(static fn (int $id): RecipientRef => new RecipientRef('player', $id, 'ar'), $ids);
    }

    public function count(AudienceSpec $spec): int
    {
        return count(array_unique(array_map('intval', (array) ($spec->ref['player_ids'] ?? []))));
    }

    public function label(AudienceSpec $spec): array
    {
        return ['key' => 'notifications::messages.audience_labels.players', 'params' => ['count' => $this->count($spec)]];
    }
}
