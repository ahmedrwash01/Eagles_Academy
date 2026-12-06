<?php

declare(strict_types=1);

namespace App\Modules\Banners\Services;

use App\Modules\Banners\Contracts\BannerTargetProvider;
use App\Modules\Banners\Enums\BannerTarget;

final class BannerTargetRegistry
{
    /** @param iterable<BannerTargetProvider> $providers */
    public function __construct(
        private readonly iterable $providers,
    ) {}

    public function find(BannerTarget $type): ?BannerTargetProvider
    {
        foreach ($this->providers as $provider) {
            if ($provider->type() === $type) {
                return $provider;
            }
        }

        return null;
    }

    /** @return array<string, list<array{id: string|int, label: string}>> */
    public function allOptions(): array
    {
        $out = [];
        foreach ($this->providers as $provider) {
            $out[$provider->type()->value] = $provider->options();
        }

        return $out;
    }
}
