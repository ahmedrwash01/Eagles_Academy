<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Audiences;

use App\Modules\Billing\Enums\SubscriptionStatus;
use App\Modules\Billing\Models\Subscription;
use App\Modules\Billing\Support\SubscriptionRules;
use App\Modules\Notifications\Contracts\AudienceResolver;
use App\Modules\Notifications\DTOs\AudienceSpec;
use App\Modules\Notifications\DTOs\RecipientRef;
use App\Modules\Players\Models\Guardian;

final class LatePayersAudienceResolver implements AudienceResolver
{
    public function __construct(
        private readonly SubscriptionRules $rules,
    ) {}

    public function type(): string
    {
        return 'late_payers';
    }

    public function resolve(AudienceSpec $spec): array
    {
        $guardianIds = $this->lateGuardianIds($spec->branchId);

        return Guardian::query()
            ->whereIn('id', $guardianIds)
            ->get(['id', 'locale'])
            ->map(static fn (Guardian $g): RecipientRef => new RecipientRef('guardian', $g->id, (string) ($g->locale ?? 'ar')))
            ->values()
            ->all();
    }

    public function count(AudienceSpec $spec): int
    {
        return count($this->lateGuardianIds($spec->branchId));
    }

    public function label(AudienceSpec $spec): array
    {
        return ['key' => 'notifications::messages.audience_labels.late_payers', 'params' => ['count' => $this->count($spec)]];
    }

    /** @return list<int> */
    private function lateGuardianIds(?int $branchId): array
    {
        $subs = Subscription::query()
            ->when($branchId !== null, static fn ($q) => $q->whereHas('player', static fn ($p) => $p->where('branch_id', $branchId)))
            ->where('status', SubscriptionStatus::Unpaid->value)
            ->with(['player:id,guardian_id,status', 'payment:id,status'])
            ->get();

        $ids = [];
        foreach ($subs as $sub) {
            if ($this->rules->isLate($sub) && $sub->player?->guardian_id !== null) {
                $ids[(int) $sub->player->guardian_id] = true;
            }
        }

        return array_keys($ids);
    }
}
