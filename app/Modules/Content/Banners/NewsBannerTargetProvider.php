<?php

declare(strict_types=1);

namespace App\Modules\Content\Banners;

use App\Modules\Banners\Contracts\BannerTargetProvider;
use App\Modules\Banners\Enums\BannerTarget;
use App\Modules\Content\Enums\NewsStatus;
use App\Modules\Content\Models\NewsPost;
use Illuminate\Database\Eloquent\Builder;

final class NewsBannerTargetProvider implements BannerTargetProvider
{
    public function type(): BannerTarget
    {
        return BannerTarget::News;
    }

    public function label(): string
    {
        return __('banners::messages.targets.news');
    }

    public function options(?string $search = null, int $limit = 20): array
    {
        return NewsPost::query()
            ->where('status', NewsStatus::Published->value)
            ->when($search !== null && trim($search) !== '', static function (Builder $q) use ($search): void {
                $term = '%'.trim($search).'%';
                $q->where(static fn (Builder $sub) => $sub->where('title_ar', 'like', $term)->orWhere('title_en', 'like', $term));
            })
            ->orderByDesc('id')
            ->limit($limit)
            ->get()
            ->map(static fn (NewsPost $p): array => ['id' => $p->id, 'label' => $p->title])
            ->values()
            ->all();
    }

    public function exists(int|string $id): bool
    {
        return NewsPost::query()->where('status', NewsStatus::Published->value)->whereKey((int) $id)->exists();
    }

    public function resolveLabel(int|string $id): ?string
    {
        return NewsPost::query()->find((int) $id)?->title;
    }
}
