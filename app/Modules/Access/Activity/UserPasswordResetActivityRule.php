<?php

declare(strict_types=1);

namespace App\Modules\Access\Activity;

use App\Modules\Access\Events\UserPasswordReset;
use App\Modules\Access\Models\User;
use App\Modules\Activity\Contracts\ActivityRule;
use App\Modules\Activity\DTOs\ActivityDraft;

final class UserPasswordResetActivityRule implements ActivityRule
{
    public function eventClass(): string
    {
        return UserPasswordReset::class;
    }

    public function build(object $event): ?ActivityDraft
    {
        if (! $event instanceof UserPasswordReset) {
            return null;
        }

        $user = User::query()->find($event->userId);

        return new ActivityDraft(
            action: 'access.user_password_reset',
            subjectType: 'user',
            subjectId: $event->userId,
            params: ['name' => $user->name ?? ('#'.$event->userId)],
            linkRoute: 'users.index',
        );
    }
}
