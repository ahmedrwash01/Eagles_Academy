<?php

declare(strict_types=1);

namespace App\Modules\Access\Actions;

use App\Modules\Access\Events\UserSuspended;
use App\Modules\Access\Models\User;
use App\Modules\Access\Services\InvalidateUserSessions;
use App\Modules\Access\Services\UserPolicyService;
use DomainException;

final class SuspendUser
{
    public function __construct(
        private readonly UserPolicyService $policy,
        private readonly InvalidateUserSessions $sessions,
    ) {}

    public function handle(User $actor, User $target): void
    {
        if (! $this->policy->canSuspend($actor, $target)) {
            throw new DomainException(__('access::messages.errors.cannot_suspend'));
        }

        $target->update(['is_active' => false]);
        $this->sessions->handle($target->id);
        UserSuspended::dispatch($target->id);
    }
}
