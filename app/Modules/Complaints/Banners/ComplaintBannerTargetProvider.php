<?php

declare(strict_types=1);

namespace App\Modules\Complaints\Banners;

use App\Modules\Banners\Contracts\BannerTargetProvider;
use App\Modules\Banners\Enums\BannerTarget;
use App\Modules\Complaints\Models\Complaint;
use Illuminate\Database\Eloquent\Builder;

final class ComplaintBannerTargetProvider implements BannerTargetProvider
{
    public function type(): BannerTarget
    {
        return BannerTarget::Complaint;
    }

    public function label(): string
    {
        return __('banners::messages.targets.complaint');
    }

    public function options(?string $search = null, int $limit = 20): array
    {
        return Complaint::withoutBranchScope()
            ->when($search !== null && trim($search) !== '', static function (Builder $q) use ($search): void {
                $term = '%'.trim($search).'%';
                $q->where(static fn (Builder $sub) => $sub->where('reference', 'like', $term)->orWhere('subject', 'like', $term));
            })
            ->orderByDesc('id')
            ->limit($limit)
            ->get(['id', 'reference', 'subject'])
            ->map(static fn (Complaint $c): array => ['id' => $c->id, 'label' => "{$c->reference} · {$c->subject}"])
            ->values()
            ->all();
    }

    public function exists(int|string $id): bool
    {
        return Complaint::withoutBranchScope()->whereKey((int) $id)->exists();
    }

    public function resolveLabel(int|string $id): ?string
    {
        $c = Complaint::withoutBranchScope()->find((int) $id);

        return $c !== null ? "{$c->reference} · {$c->subject}" : null;
    }
}
