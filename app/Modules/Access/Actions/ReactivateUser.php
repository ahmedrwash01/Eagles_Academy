<?php

declare(strict_types=1);

namespace App\Modules\Access\Actions;

use App\Modules\Access\Events\UserReactivated;
use App\Modules\Access\Models\User;
use App\Modules\Access\Services\UserPolicyService;
use DomainException;

final class ReactivateUser
{
    public function __construct(
        private readonly UserPolicyService $policy,
    ) {}

    public function handle(User $actor, User $target): void
    {
        if (! $this->policy->canEdit($actor, $target)) {
            throw new DomainException(__('access::messages.errors.forbidden_user'));
        }

        $target->update(['is_active' => true]);
        UserReactivated::dispatch($target->id);
    }
}
