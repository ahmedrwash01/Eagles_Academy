<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Audiences;

use App\Modules\Notifications\Contracts\AudienceResolver;
use App\Modules\Notifications\DTOs\AudienceSpec;
use App\Modules\Notifications\DTOs\RecipientRef;
use App\Modules\Players\Enums\PlayerStatus;
use App\Modules\Players\Models\Guardian;
use App\Modules\Players\Models\Player;

final class ParentsAudienceResolver implements AudienceResolver
{
    public function type(): string
    {
        return 'parents';
    }

    public function resolve(AudienceSpec $spec): array
    {
        $ids = Player::withoutBranchScope()
            ->when($spec->branchId !== null, static fn ($q) => $q->where('branch_id', $spec->branchId))
            ->where('status', PlayerStatus::Active->value)
            ->whereNotNull('guardian_id')
            ->distinct()
            ->pluck('guardian_id');

        return Guardian::query()
            ->whereIn('id', $ids)
            ->get(['id', 'locale'])
            ->map(static fn (Guardian $g): RecipientRef => new RecipientRef('guardian', $g->id, (string) ($g->locale ?? 'ar')))
            ->values()
            ->all();
    }

    public function count(AudienceSpec $spec): int
    {
        return Player::withoutBranchScope()
            ->when($spec->branchId !== null, static fn ($q) => $q->where('branch_id', $spec->branchId))
            ->where('status', PlayerStatus::Active->value)
            ->whereNotNull('guardian_id')
            ->distinct('guardian_id')
            ->count('guardian_id');
    }

    public function label(AudienceSpec $spec): array
    {
        return ['key' => 'notifications::messages.audience_labels.parents', 'params' => ['count' => $this->count($spec)]];
    }
}
