<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Audiences;

use App\Modules\Notifications\Contracts\AudienceResolver;
use App\Modules\Notifications\DTOs\AudienceSpec;
use App\Modules\Notifications\DTOs\RecipientRef;
use App\Modules\Players\Enums\PlayerStatus;
use App\Modules\Players\Models\Player;

final class PlayersAudienceResolver implements AudienceResolver
{
    public function type(): string
    {
        return 'players';
    }

    public function resolve(AudienceSpec $spec): array
    {
        return Player::withoutBranchScope()
            ->when($spec->branchId !== null, static fn ($q) => $q->where('branch_id', $spec->branchId))
            ->where('status', PlayerStatus::Active->value)
            ->pluck('id')
            ->map(static fn ($id): RecipientRef => new RecipientRef('player', (int) $id, 'ar'))
            ->values()
            ->all();
    }

    public function count(AudienceSpec $spec): int
    {
        return Player::withoutBranchScope()
            ->when($spec->branchId !== null, static fn ($q) => $q->where('branch_id', $spec->branchId))
            ->where('status', PlayerStatus::Active->value)
            ->count();
    }

    public function label(AudienceSpec $spec): array
    {
        return ['key' => 'notifications::messages.audience_labels.players', 'params' => ['count' => $this->count($spec)]];
    }
}
