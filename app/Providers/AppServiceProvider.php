<?php

declare(strict_types=1);

namespace App\Providers;

use App\Modules\Access\Models\User;
use App\Modules\Players\Models\Guardian;
use App\Modules\Players\Models\Player;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

final class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Model::shouldBeStrict(! $this->app->isProduction());

        Relation::morphMap([
            'guardian' => Guardian::class,
            'player' => Player::class,
            'user' => User::class,
        ]);

        RateLimiter::for('search', static fn (Request $request): Limit => Limit::perMinute(60)->by((string) ($request->user()?->id ?: $request->ip())));
        RateLimiter::for('password-reset', static fn (Request $request): Limit => Limit::perMinute(10)->by((string) ($request->user()?->id ?: $request->ip())));
        RateLimiter::for('pos-return-approval', static fn (Request $request): Limit => Limit::perMinute(10)->by((string) ($request->user()?->id ?: $request->ip())));
        RateLimiter::for('notifications-send', static fn (Request $request): Limit => Limit::perMinute(20)->by((string) ($request->user()?->id ?: $request->ip())));
    }
}
