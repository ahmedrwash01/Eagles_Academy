<?php

declare(strict_types=1);

namespace App\Modules\Forum\Banners;

use App\Modules\Banners\Contracts\BannerTargetProvider;
use App\Modules\Banners\Enums\BannerTarget;
use App\Modules\Forum\Enums\EventStatus;
use App\Modules\Forum\Models\ForumEvent;
use Illuminate\Database\Eloquent\Builder;

final class ForumBannerTargetProvider implements BannerTargetProvider
{
    public function type(): BannerTarget
    {
        return BannerTarget::Event;
    }

    public function label(): string
    {
        return __('banners::messages.targets.event');
    }

    public function options(?string $search = null, int $limit = 20): array
    {
        return ForumEvent::withoutBranchScope()
            ->where('status', EventStatus::Published->value)
            ->when($search !== null && trim($search) !== '', static function (Builder $q) use ($search): void {
                $term = '%'.trim($search).'%';
                $q->where(static fn (Builder $sub) => $sub->where('title_ar', 'like', $term)->orWhere('title_en', 'like', $term));
            })
            ->orderByDesc('starts_at')
            ->limit($limit)
            ->get()
            ->map(static fn (ForumEvent $e): array => ['id' => $e->id, 'label' => $e->title])
            ->values()
            ->all();
    }

    public function exists(int|string $id): bool
    {
        return ForumEvent::withoutBranchScope()->where('status', EventStatus::Published->value)->whereKey((int) $id)->exists();
    }

    public function resolveLabel(int|string $id): ?string
    {
        return ForumEvent::withoutBranchScope()->find((int) $id)?->title;
    }
}
