<?php

declare(strict_types=1);

namespace App\Modules\Forum;

use App\Modules\Forum\Banners\ForumBannerTargetProvider;
use App\Modules\Forum\Notifications\ForumEventPublishedRule;
use App\Modules\Forum\Sections\ForumSection;
use App\Modules\Forum\Tabs\ForumTab;
use Illuminate\Support\ServiceProvider;

final class ForumServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->tag(ForumTab::class, 'content.tabs');
        $this->app->tag(ForumSection::class, 'academy.sections');
        $this->app->tag(ForumBannerTargetProvider::class, 'banners.targets');
        $this->app->tag(ForumEventPublishedRule::class, 'notifications.rules');
    }
}
