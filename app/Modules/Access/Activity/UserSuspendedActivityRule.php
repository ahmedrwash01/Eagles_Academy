<?php

declare(strict_types=1);

namespace App\Modules\Access\Activity;

use App\Modules\Access\Events\UserSuspended;
use App\Modules\Access\Models\User;
use App\Modules\Activity\Contracts\ActivityRule;
use App\Modules\Activity\DTOs\ActivityDraft;

final class UserSuspendedActivityRule implements ActivityRule
{
    public function eventClass(): string
    {
        return UserSuspended::class;
    }

    public function build(object $event): ?ActivityDraft
    {
        if (! $event instanceof UserSuspended) {
            return null;
        }

        $user = User::query()->find($event->userId);

        return new ActivityDraft(
            action: 'access.user_suspended',
            subjectType: 'user',
            subjectId: $event->userId,
            params: ['name' => $user->name ?? ('#'.$event->userId)],
            linkRoute: 'users.index',
        );
    }
}
