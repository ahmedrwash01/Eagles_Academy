<?php

declare(strict_types=1);

namespace App\Modules\Complaints;

use App\Modules\Complaints\Activity\ComplaintRepliedActivityRule;
use App\Modules\Complaints\Banners\ComplaintBannerTargetProvider;
use App\Modules\Complaints\Notifications\ComplaintReplyRule;
use App\Modules\Complaints\Providers\ComplaintsBadgeProvider;
use App\Modules\Complaints\Tabs\ComplaintsTab;
use App\Modules\Shared\Contracts\NavBadgeProvider;
use Illuminate\Support\ServiceProvider;

final class ComplaintsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->tag(ComplaintsBadgeProvider::class, NavBadgeProvider::class);
        $this->app->tag(ComplaintsTab::class, 'content.tabs');
        $this->app->tag(ComplaintBannerTargetProvider::class, 'banners.targets');
        $this->app->tag(ComplaintReplyRule::class, 'notifications.rules');
        $this->app->tag(ComplaintRepliedActivityRule::class, 'activity.rules');
    }
}
