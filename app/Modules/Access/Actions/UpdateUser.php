<?php

declare(strict_types=1);

namespace App\Modules\Access\Actions;

use App\Modules\Access\Models\User;
use App\Modules\Access\Services\UserPolicyService;
use DomainException;

final class UpdateUser
{
    public function __construct(
        private readonly UserPolicyService $policy,
    ) {}

    /** @param array<string, mixed> $attributes */
    public function handle(User $actor, User $target, array $attributes): User
    {
        if (! $this->policy->canEdit($actor, $target)) {
            throw new DomainException(__('access::messages.errors.forbidden_user'));
        }

        $target->update([
            'name' => $attributes['name'],
            'username' => strtolower(trim((string) $attributes['username'])),
            'job_title' => $attributes['job_title'] ?? null,
            'phone' => $attributes['phone'] ?? null,
            'branch_id' => $target->is_owner ? ($attributes['branch_id'] ?? $target->branch_id) : $attributes['branch_id'],
        ]);

        return $target;
    }
}
