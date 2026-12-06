<?php

declare(strict_types=1);

namespace App\Modules\Players;

use App\Modules\Access\Services\AccessService;
use App\Modules\Players\Activity\PlayerActivatedActivityRule;
use App\Modules\Players\Activity\PlayerReactivatedActivityRule;
use App\Modules\Players\Activity\PlayerRejectedActivityRule;
use App\Modules\Players\Activity\PlayerSuspendedActivityRule;
use App\Modules\Players\Banners\PlayerBannerTargetProvider;
use App\Modules\Players\Events\PlayerActivated;
use App\Modules\Players\Listeners\CreateKitDeliveries;
use App\Modules\Players\Listeners\RecordJoinedTransfer;
use App\Modules\Players\Models\Player;
use App\Modules\Players\Notifications\HealthCertificateRule;
use App\Modules\Players\Notifications\PlayerActivatedRule;
use App\Modules\Players\Notifications\PlayerReactivatedRule;
use App\Modules\Players\Notifications\PlayerRejectedRule;
use App\Modules\Players\Notifications\PlayerSuspendedRule;
use App\Modules\Players\Profile\Contracts\ProfileHeaderBadge;
use App\Modules\Players\Profile\Contracts\ProfileSection;
use App\Modules\Players\Profile\Sections\HealthCertificateSection;
use App\Modules\Players\Profile\Sections\KitSection;
use App\Modules\Players\Profile\Sections\PersonalDataSection;
use App\Modules\Players\Profile\Sections\TransfersSection;
use App\Modules\Players\Profile\Services\ProfileHeaderBadgeRegistry;
use App\Modules\Players\Profile\Services\ProfileSectionRegistry;
use App\Modules\Players\Providers\PlayersBadgeProvider;
use App\Modules\Shared\Contracts\NavBadgeProvider;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

final class PlayersServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->tag(PlayersBadgeProvider::class, NavBadgeProvider::class);
        $this->app->tag(PlayerBannerTargetProvider::class, 'banners.targets');
        $this->app->tag([
            PlayerActivatedRule::class,
            PlayerRejectedRule::class,
            PlayerSuspendedRule::class,
            PlayerReactivatedRule::class,
            HealthCertificateRule::class,
        ], 'notifications.rules');
        $this->app->tag([
            PlayerActivatedActivityRule::class,
            PlayerRejectedActivityRule::class,
            PlayerSuspendedActivityRule::class,
            PlayerReactivatedActivityRule::class,
        ], 'activity.rules');

        $this->app->tag([
            PersonalDataSection::class,
            HealthCertificateSection::class,
            KitSection::class,
            TransfersSection::class,
        ], ProfileSection::class);

        $this->app->bind(ProfileSectionRegistry::class, function (Application $app): ProfileSectionRegistry {
            /** @var iterable<ProfileSection> $sections */
            $sections = $app->tagged(ProfileSection::class);

            return new ProfileSectionRegistry(
                $app->make(AccessService::class),
                $sections,
            );
        });

        $this->app->bind(ProfileHeaderBadgeRegistry::class, function (Application $app): ProfileHeaderBadgeRegistry {
            /** @var iterable<ProfileHeaderBadge> $badges */
            $badges = $app->tagged(ProfileHeaderBadge::class);

            return new ProfileHeaderBadgeRegistry(
                $app->make(AccessService::class),
                $badges,
            );
        });
    }

    public function boot(): void
    {
        Relation::morphMap([
            'player' => Player::class,
        ]);

        Event::listen(PlayerActivated::class, RecordJoinedTransfer::class);
        Event::listen(PlayerActivated::class, CreateKitDeliveries::class);
    }
}
