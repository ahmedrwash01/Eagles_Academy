<?php

declare(strict_types=1);

namespace App\Modules\Activity\Services;

use App\Modules\Access\Enums\PageKey;
use App\Modules\Access\Models\User;
use App\Modules\Access\Services\AccessService;
use App\Modules\Activity\Models\ActivityEntry;
use Illuminate\Support\Facades\Route;
use Throwable;

final class ActivityLinkResolver
{
    public function __construct(
        private readonly AccessService $access,
    ) {}

    public function resolve(ActivityEntry $entry, User $actor): ?string
    {
        if ($entry->link_route === null || ! Route::has($entry->link_route)) {
            return null;
        }

        $page = $this->pageForRoute($entry->link_route);
        if ($page !== null && ! $this->access->canAccess($actor, $page)) {
            return null;
        }

        try {
            return route($entry->link_route, $entry->link_params ?? []);
        } catch (Throwable) {
            return null;
        }
    }

    private function pageForRoute(string $routeName): ?PageKey
    {
        $prefix = explode('.', $routeName)[0];

        return match ($prefix) {
            'players' => PageKey::Players,
            'pos' => PageKey::Pos,
            'subscriptions' => PageKey::Subscriptions,
            'complaints', 'content', 'trips' => PageKey::Content,
            'lineup' => PageKey::Lineup,
            'private-bookings' => PageKey::PrivateBookings,
            'users' => PageKey::Users,
            'settings' => PageKey::Settings,
            default => null,
        };
    }
}
