<?php

declare(strict_types=1);

namespace App\Modules\Access;

use App\Modules\Access\Activity\UserCreatedActivityRule;
use App\Modules\Access\Activity\UserPagesChangedActivityRule;
use App\Modules\Access\Activity\UserPasswordResetActivityRule;
use App\Modules\Access\Activity\UserReactivatedActivityRule;
use App\Modules\Access\Activity\UserSuspendedActivityRule;
use App\Modules\Access\Console\MakeOwnerCommand;
use Illuminate\Support\ServiceProvider;

final class AccessServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->tag([
            UserCreatedActivityRule::class,
            UserPagesChangedActivityRule::class,
            UserSuspendedActivityRule::class,
            UserReactivatedActivityRule::class,
            UserPasswordResetActivityRule::class,
        ], 'activity.rules');
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->commands([
                MakeOwnerCommand::class,
            ]);
        }
    }
}
