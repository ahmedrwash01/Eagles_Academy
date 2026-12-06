<?php

declare(strict_types=1);

namespace App\Modules\Trips\Banners;

use App\Modules\Banners\Contracts\BannerTargetProvider;
use App\Modules\Banners\Enums\BannerTarget;
use App\Modules\Trips\Enums\TripStatus;
use App\Modules\Trips\Models\Trip;
use Illuminate\Database\Eloquent\Builder;

final class TripBannerTargetProvider implements BannerTargetProvider
{
    public function type(): BannerTarget
    {
        return BannerTarget::Trip;
    }

    public function label(): string
    {
        return __('banners::messages.targets.trip');
    }

    public function options(?string $search = null, int $limit = 20): array
    {
        return Trip::withoutBranchScope()
            ->where('status', TripStatus::Published->value)
            ->when($search !== null && trim($search) !== '', static function (Builder $q) use ($search): void {
                $term = '%'.trim($search).'%';
                $q->where(static fn (Builder $sub) => $sub->where('title_ar', 'like', $term)->orWhere('title_en', 'like', $term));
            })
            ->orderByDesc('starts_on')
            ->limit($limit)
            ->get()
            ->map(static fn (Trip $t): array => ['id' => $t->id, 'label' => $t->title])
            ->values()
            ->all();
    }

    public function exists(int|string $id): bool
    {
        return Trip::withoutBranchScope()->where('status', TripStatus::Published->value)->whereKey((int) $id)->exists();
    }

    public function resolveLabel(int|string $id): ?string
    {
        return Trip::withoutBranchScope()->find((int) $id)?->title;
    }
}
