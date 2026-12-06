<?php

declare(strict_types=1);

namespace App\Modules\Banners;

use App\Modules\Banners\Contracts\BannerTargetProvider;
use App\Modules\Banners\Services\BannerTargetRegistry;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\ServiceProvider;

final class BannersServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(BannerTargetRegistry::class, static function (Application $app): BannerTargetRegistry {
            /** @var iterable<BannerTargetProvider> $providers */
            $providers = $app->tagged('banners.targets');

            return new BannerTargetRegistry($providers);
        });
    }
}
