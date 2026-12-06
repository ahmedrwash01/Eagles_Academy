<?php

declare(strict_types=1);

namespace App\Modules\Access\Http\Controllers;

use App\Modules\Access\Models\User;
use App\Modules\Access\Services\UserPolicyService;
use App\Modules\Activity\Queries\UserActivity;
use App\Modules\Activity\Services\ActivityLinkResolver;
use Illuminate\Http\Request;
use Illuminate\View\View;

final class UserActivityController
{
    public function __invoke(
        Request $request,
        User $user,
        UserPolicyService $policy,
        UserActivity $query,
        ActivityLinkResolver $links,
    ): View {
        /** @var User $actor */
        $actor = $request->user();

        abort_unless($policy->canView($actor, $user), 403);

        $entries = $query->execute($user);
        $view = $request->boolean('partial') ? 'access::users.partials.activity-list' : 'access::users.activity';

        return view($view, [
            'target' => $user,
            'entries' => $entries,
            'links' => $links,
        ]);
    }
}
