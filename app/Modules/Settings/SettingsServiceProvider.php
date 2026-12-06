<?php

declare(strict_types=1);

namespace App\Modules\Settings;

use App\Modules\Settings\Activity\SettingsUpdatedActivityRule;
use App\Modules\Settings\Services\SettingsRepository;
use Illuminate\Support\ServiceProvider;

final class SettingsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->scoped(SettingsRepository::class);
        $this->app->tag(SettingsUpdatedActivityRule::class, 'activity.rules');
    }
}
