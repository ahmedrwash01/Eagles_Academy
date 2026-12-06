<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Audiences;

use App\Modules\Coaches\Models\Coach;
use App\Modules\Notifications\Contracts\AudienceResolver;
use App\Modules\Notifications\DTOs\AudienceSpec;
use App\Modules\Notifications\DTOs\RecipientRef;
use App\Modules\Players\Enums\PlayerStatus;
use App\Modules\Players\Models\Guardian;
use App\Modules\Players\Models\Player;

final class AllAudienceResolver implements AudienceResolver
{
    public function type(): string
    {
        return 'all';
    }

    public function resolve(AudienceSpec $spec): array
    {
        $players = Player::withoutBranchScope()
            ->when($spec->branchId !== null, static fn ($q) => $q->where('branch_id', $spec->branchId))
            ->where('status', PlayerStatus::Active->value)
            ->get(['id', 'guardian_id']);

        $guardianIds = $players->pluck('guardian_id')->filter()->unique()->values()->all();
        $guardians = Guardian::query()->whereIn('id', $guardianIds)->get(['id', 'locale']);

        $coaches = Coach::withoutBranchScope()
            ->when($spec->branchId !== null, static fn ($q) => $q->where('branch_id', $spec->branchId))
            ->whereNotNull('user_id')
            ->with('user:id,locale')
            ->get(['id', 'user_id']);

        $refs = [];
        foreach ($guardians as $g) {
            $refs[] = new RecipientRef('guardian', $g->id, (string) ($g->locale ?? 'ar'));
        }
        foreach ($players as $p) {
            $refs[] = new RecipientRef('player', $p->id, 'ar');
        }
        foreach ($coaches as $c) {
            if ($c->user_id !== null) {
                $refs[] = new RecipientRef('user', $c->user_id, (string) ($c->user->locale ?? 'ar'));
            }
        }

        return $refs;
    }

    public function count(AudienceSpec $spec): int
    {
        $playerCount = Player::withoutBranchScope()
            ->when($spec->branchId !== null, static fn ($q) => $q->where('branch_id', $spec->branchId))
            ->where('status', PlayerStatus::Active->value)
            ->count();

        $guardianCount = Player::withoutBranchScope()
            ->when($spec->branchId !== null, static fn ($q) => $q->where('branch_id', $spec->branchId))
            ->where('status', PlayerStatus::Active->value)
            ->whereNotNull('guardian_id')
            ->distinct('guardian_id')
            ->count('guardian_id');

        $coachCount = Coach::withoutBranchScope()
            ->when($spec->branchId !== null, static fn ($q) => $q->where('branch_id', $spec->branchId))
            ->whereNotNull('user_id')
            ->distinct('user_id')
            ->count('user_id');

        return $playerCount + $guardianCount + $coachCount;
    }

    public function label(AudienceSpec $spec): array
    {
        return ['key' => 'notifications::messages.audience_labels.all', 'params' => ['count' => $this->count($spec)]];
    }
}
