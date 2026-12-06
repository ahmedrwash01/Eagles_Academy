<?php

declare(strict_types=1);

namespace App\Modules\Dashboard\Http\Controllers;

use App\Modules\Academy\Services\CurrentBranch;
use App\Modules\Access\Enums\PageKey;
use App\Modules\Access\Models\User;
use App\Modules\Access\Services\AccessService;
use App\Modules\Dashboard\Services\WidgetRegistry;
use App\Modules\Shared\Support\Format;
use App\Modules\Shared\Support\Locale;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

final readonly class HomeController
{
    public function __construct(
        private WidgetRegistry $registry,
        private CurrentBranch $currentBranch,
        private AccessService $accessService,
    ) {}

    public function __invoke(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();

        $hour = now()->hour;
        $greetingKey = match (true) {
            $hour >= 5 && $hour < 12 => 'morning',
            $hour >= 12 && $hour < 17 => 'afternoon',
            default => 'evening',
        };

        $parts = preg_split('/\s+/u', trim($user->name), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $firstName = $parts[0] ?? $user->name;

        $dateFormat = Locale::isRtl() ? 'l، j F Y' : 'l, F j, Y';

        return view('dashboard::home', [
            'greeting' => __("dashboard::messages.greeting.{$greetingKey}", ['name' => $firstName]),
            'dateLabel' => Format::date(now(), $dateFormat),
            'branchName' => $this->currentBranch->current()?->name,
            'canAccessPlayers' => $this->accessService->canAccess($user, PageKey::Players),
            'canAccessFinance' => $this->accessService->canAccess($user, PageKey::Finance),
            'slots' => $this->registry->groupedFor($user),
        ]);
    }
}
