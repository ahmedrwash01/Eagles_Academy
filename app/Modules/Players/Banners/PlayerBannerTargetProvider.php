<?php

declare(strict_types=1);

namespace App\Modules\Players\Banners;

use App\Modules\Banners\Contracts\BannerTargetProvider;
use App\Modules\Banners\Enums\BannerTarget;
use App\Modules\Players\Models\Player;
use Illuminate\Database\Eloquent\Builder;

final class PlayerBannerTargetProvider implements BannerTargetProvider
{
    public function type(): BannerTarget
    {
        return BannerTarget::Player;
    }

    public function label(): string
    {
        return __('banners::messages.targets.player');
    }

    public function options(?string $search = null, int $limit = 20): array
    {
        return Player::withoutBranchScope()
            ->when($search !== null && trim($search) !== '', static fn (Builder $q) => $q->where('name', 'like', '%'.trim($search).'%'))
            ->orderBy('name')
            ->limit($limit)
            ->get(['id', 'name'])
            ->map(static fn (Player $p): array => ['id' => $p->id, 'label' => $p->name])
            ->values()
            ->all();
    }

    public function exists(int|string $id): bool
    {
        return Player::withoutBranchScope()->whereKey((int) $id)->exists();
    }

    public function resolveLabel(int|string $id): ?string
    {
        return Player::withoutBranchScope()->find((int) $id)?->name;
    }
}
