<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Audiences;

use App\Modules\Access\Models\User;
use App\Modules\Notifications\Contracts\AudienceResolver;
use App\Modules\Notifications\DTOs\AudienceSpec;
use App\Modules\Notifications\DTOs\RecipientRef;

final class UserIdsResolver implements AudienceResolver
{
    public function type(): string
    {
        return 'user_ids';
    }

    public function resolve(AudienceSpec $spec): array
    {
        $ids = array_values(array_unique(array_map('intval', (array) ($spec->ref['user_ids'] ?? []))));
        if ($ids === []) {
            return [];
        }

        return User::query()
            ->whereIn('id', $ids)
            ->get(['id', 'locale'])
            ->map(static fn (User $u): RecipientRef => new RecipientRef('user', $u->id, (string) ($u->locale ?? 'ar')))
            ->values()
            ->all();
    }

    public function count(AudienceSpec $spec): int
    {
        return count(array_unique(array_map('intval', (array) ($spec->ref['user_ids'] ?? []))));
    }

    public function label(AudienceSpec $spec): array
    {
        return ['key' => 'notifications::messages.audience_labels.coaches', 'params' => ['count' => $this->count($spec)]];
    }
}
