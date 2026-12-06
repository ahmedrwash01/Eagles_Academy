<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Audiences;

use App\Modules\Coaches\Models\Coach;
use App\Modules\Notifications\Contracts\AudienceResolver;
use App\Modules\Notifications\DTOs\AudienceSpec;
use App\Modules\Notifications\DTOs\RecipientRef;

final class CoachesAudienceResolver implements AudienceResolver
{
    public function type(): string
    {
        return 'coaches';
    }

    public function resolve(AudienceSpec $spec): array
    {
        return Coach::withoutBranchScope()
            ->when($spec->branchId !== null, static fn ($q) => $q->where('branch_id', $spec->branchId))
            ->whereNotNull('user_id')
            ->with('user:id,locale')
            ->get(['id', 'user_id'])
            ->unique('user_id')
            ->map(static fn (Coach $c): RecipientRef => new RecipientRef('user', (int) $c->user_id, (string) ($c->user->locale ?? 'ar')))
            ->values()
            ->all();
    }

    public function count(AudienceSpec $spec): int
    {
        return Coach::withoutBranchScope()
            ->when($spec->branchId !== null, static fn ($q) => $q->where('branch_id', $spec->branchId))
            ->whereNotNull('user_id')
            ->distinct('user_id')
            ->count('user_id');
    }

    public function label(AudienceSpec $spec): array
    {
        return ['key' => 'notifications::messages.audience_labels.coaches', 'params' => ['count' => $this->count($spec)]];
    }
}
