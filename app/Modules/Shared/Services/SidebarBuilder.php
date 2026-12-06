<?php

declare(strict_types=1);

namespace App\Modules\Shared\Services;

use App\Modules\Access\Enums\PageKey;
use App\Modules\Access\Models\User;
use App\Modules\Access\Services\AccessService;
use App\Modules\Shared\Contracts\NavBadgeProvider;
use Illuminate\Support\Facades\Route;

final readonly class SidebarBuilder
{
    /**
     * @param  iterable<NavBadgeProvider>  $badgeProviders
     */
    public function __construct(
        private AccessService $accessService,
        private iterable $badgeProviders = [],
    ) {}

    /**
     * @return list<array{
     *     key: string,
     *     label: string,
     *     items: list<array{
     *         page: PageKey,
     *         label: string,
     *         icon: string,
     *         route: string,
     *         url: string,
     *         badge: int|null,
     *         active: bool,
     *     }>
     * }>
     */
    public function build(User $user): array
    {
        $accessible = $this->accessService->accessiblePages($user);
        $badges = $this->collectBadges($user);

        /** @var array<string, array{label: string, items: list<PageKey>}> $groups */
        $groups = config('sidebar.groups', []);
        $result = [];

        foreach ($groups as $groupKey => $group) {
            $items = [];

            foreach ($group['items'] as $page) {
                if (! in_array($page, $accessible, true)) {
                    continue;
                }

                $routeName = $page->routeName();
                $badge = $badges[$page->value] ?? null;

                $items[] = [
                    'page' => $page,
                    'label' => __($page->labelKey()),
                    'icon' => $page->icon(),
                    'route' => $routeName,
                    'url' => Route::has($routeName) ? route($routeName) : '#',
                    'badge' => $badge !== null && $badge > 0 ? $badge : null,
                    'active' => request()->routeIs(...$page->activePatterns()),
                ];
            }

            if ($items === []) {
                continue;
            }

            $result[] = [
                'key' => $groupKey,
                'label' => __($group['label']),
                'items' => $items,
            ];
        }

        return $result;
    }

    /**
     * @return array<string, int>
     */
    private function collectBadges(User $user): array
    {
        $badges = [];

        foreach ($this->badgeProviders as $provider) {
            foreach ($provider->counts($user) as $page => $count) {
                $badges[$page] = ($badges[$page] ?? 0) + $count;
            }
        }

        return $badges;
    }
}
