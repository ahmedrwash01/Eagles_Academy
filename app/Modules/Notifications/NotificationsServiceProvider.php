<?php

declare(strict_types=1);

namespace App\Modules\Notifications;

use App\Modules\Notifications\Audiences\AllAudienceResolver;
use App\Modules\Notifications\Audiences\CoachesAudienceResolver;
use App\Modules\Notifications\Audiences\GuardiansOfPlayersResolver;
use App\Modules\Notifications\Audiences\LatePayersAudienceResolver;
use App\Modules\Notifications\Audiences\ParentsAudienceResolver;
use App\Modules\Notifications\Audiences\PlayerIdsResolver;
use App\Modules\Notifications\Audiences\PlayersAudienceResolver;
use App\Modules\Notifications\Audiences\PlayersListAudienceResolver;
use App\Modules\Notifications\Audiences\TeamAudienceResolver;
use App\Modules\Notifications\Audiences\UserIdsResolver;
use App\Modules\Notifications\Console\SendScheduledNotificationsCommand;
use App\Modules\Notifications\Contracts\AudienceResolver;
use App\Modules\Notifications\Contracts\AutomaticNotification;
use App\Modules\Notifications\Contracts\PushGateway;
use App\Modules\Notifications\Services\AudienceResolverRegistry;
use App\Modules\Notifications\Services\AutomaticNotificationDispatcher;
use App\Modules\Notifications\Services\AutomaticNotificationRegistry;
use App\Modules\Notifications\Services\FcmPushGateway;
use App\Modules\Notifications\Services\LogPushGateway;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

final class NotificationsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->tag([
            AllAudienceResolver::class,
            ParentsAudienceResolver::class,
            PlayersAudienceResolver::class,
            CoachesAudienceResolver::class,
            TeamAudienceResolver::class,
            PlayersListAudienceResolver::class,
            LatePayersAudienceResolver::class,
            GuardiansOfPlayersResolver::class,
            PlayerIdsResolver::class,
            UserIdsResolver::class,
        ], 'notifications.audiences');

        $this->app->singleton(AudienceResolverRegistry::class, static function (Application $app): AudienceResolverRegistry {
            /** @var iterable<AudienceResolver> $resolvers */
            $resolvers = $app->tagged('notifications.audiences');

            return new AudienceResolverRegistry($resolvers);
        });

        $this->app->singleton(AutomaticNotificationRegistry::class, static function (Application $app): AutomaticNotificationRegistry {
            /** @var iterable<AutomaticNotification> $rules */
            $rules = $app->tagged('notifications.rules');

            return new AutomaticNotificationRegistry($rules);
        });

        $this->app->bind(PushGateway::class, static function (Application $app): PushGateway {
            return config('notifications.driver') === 'fcm'
                ? $app->make(FcmPushGateway::class)
                : $app->make(LogPushGateway::class);
        });

        $this->commands([SendScheduledNotificationsCommand::class]);
    }

    public function boot(): void
    {
        RateLimiter::for('manual-notifications', static function (Request $request): Limit {
            $perMin = max(1, (int) config('notifications.manual_throttle_per_minute', 10));
            $user = $request->user();

            return Limit::perMinute($perMin)->by((string) ($user !== null ? $user->id : $request->ip()));
        });

        $this->callAfterResolving(Schedule::class, static function (Schedule $schedule): void {
            $schedule->command(SendScheduledNotificationsCommand::class)->everyMinute()->withoutOverlapping();
        });

        /** @var AutomaticNotificationRegistry $registry */
        $registry = $this->app->make(AutomaticNotificationRegistry::class);
        foreach ($registry->subscribedEvents() as $eventClass) {
            Event::listen($eventClass, function (object $event): void {
                $this->app->make(AutomaticNotificationDispatcher::class)->handle($event);
            });
        }
    }
}
