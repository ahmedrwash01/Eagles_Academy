<?php

declare(strict_types=1);

namespace App\Modules\Banners\Contracts;

use App\Modules\Banners\Enums\BannerTarget;

interface BannerTargetProvider
{
    public function type(): BannerTarget;

    public function label(): string;

    /** @return list<array{id: string|int, label: string}> */
    public function options(?string $search = null, int $limit = 20): array;

    public function exists(int|string $id): bool;

    public function resolveLabel(int|string $id): ?string;
}
