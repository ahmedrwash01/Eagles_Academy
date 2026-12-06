<?php

declare(strict_types=1);

namespace App\Modules\Access\Services;

use App\Modules\Access\Enums\PageKey;
use App\Modules\Access\Models\User;

final class UserPolicyService
{
    public function __construct(
        private readonly AccessService $access,
    ) {}

    public function canView(User $actor, User $target): bool
    {
        if ($actor->is_owner) {
            return true;
        }

        return ! $target->is_owner && $target->branch_id === $actor->branch_id;
    }

    public function canEdit(User $actor, User $target): bool
    {
        if ($target->is_owner && ! $actor->is_owner) {
            return false;
        }

        return $this->canView($actor, $target);
    }

    public function canEditPages(User $actor, User $target): bool
    {
        if ($actor->id === $target->id || $target->is_owner) {
            return false;
        }

        return $this->canEdit($actor, $target);
    }

    public function canGrantPage(User $actor, PageKey $page): bool
    {
        if ($page === PageKey::Users && ! $actor->is_owner) {
            return false;
        }

        return $this->access->canAccess($actor, $page);
    }

    public function canSuspend(User $actor, User $target): bool
    {
        if ($actor->id === $target->id) {
            return false;
        }

        if (! $this->canEdit($actor, $target)) {
            return false;
        }

        if ($target->is_owner && $target->is_active) {
            $activeOwners = User::query()
                ->where('is_owner', true)
                ->where('is_active', true)
                ->count();

            return $activeOwners > 1;
        }

        return true;
    }

    public function canResetPassword(User $actor, User $target): bool
    {
        return $actor->id !== $target->id && $this->canEdit($actor, $target);
    }
}
