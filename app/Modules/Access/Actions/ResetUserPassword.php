<?php

declare(strict_types=1);

namespace App\Modules\Access\Actions;

use App\Modules\Access\Events\UserPasswordReset;
use App\Modules\Access\Models\User;
use App\Modules\Access\Services\InvalidateUserSessions;
use App\Modules\Access\Services\UserPolicyService;
use DomainException;
use Illuminate\Support\Str;

final class ResetUserPassword
{
    public function __construct(
        private readonly UserPolicyService $policy,
        private readonly InvalidateUserSessions $sessions,
    ) {}

    public function handle(User $actor, User $target): string
    {
        if (! $this->policy->canEdit($actor, $target)) {
            throw new DomainException(__('access::messages.errors.forbidden_user'));
        }

        $plain = Str::random(10).'a1';
        $target->update([
            'password' => $plain,
            'must_change_password' => true,
        ]);

        $this->sessions->handle($target->id);
        UserPasswordReset::dispatch($target->id);

        return $plain;
    }
}
