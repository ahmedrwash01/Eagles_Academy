<?php

declare(strict_types=1);

namespace App\Modules\AcademyPages\Banners;

use App\Modules\AcademyPages\Models\AcademySection;
use App\Modules\Banners\Contracts\BannerTargetProvider;
use App\Modules\Banners\Enums\BannerTarget;

final class AcademySectionBannerTargetProvider implements BannerTargetProvider
{
    public function type(): BannerTarget
    {
        return BannerTarget::AcademySection;
    }

    public function label(): string
    {
        return __('banners::messages.targets.academy_section');
    }

    public function options(?string $search = null, int $limit = 20): array
    {
        return AcademySection::query()
            ->where('is_visible', true)
            ->limit($limit)
            ->get()
            ->map(static fn (AcademySection $s): array => ['id' => $s->key, 'label' => __('academy-pages::messages.sections.'.$s->key)])
            ->values()
            ->all();
    }

    public function exists(int|string $id): bool
    {
        return AcademySection::query()->where('is_visible', true)->where('key', (string) $id)->exists();
    }

    public function resolveLabel(int|string $id): ?string
    {
        $key = (string) $id;

        return AcademySection::query()->where('key', $key)->exists()
            ? __('academy-pages::messages.sections.'.$key)
            : null;
    }
}
