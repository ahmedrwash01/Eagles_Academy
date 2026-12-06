<?php

declare(strict_types=1);

namespace App\Modules\Pos\Services;

use App\Modules\Access\Models\User;
use App\Modules\Pos\Exceptions\ReturnNotAllowed;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;

final class ReturnApprover
{
    public function verify(string $username, string $password, int $actorId): User
    {
        $key = 'pos-return-approval:'.$actorId;
        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw new ReturnNotAllowed(__('pos::messages.errors.approval_throttled'));
        }

        $owner = User::query()
            ->where('username', trim($username))
            ->where('is_owner', true)
            ->where('is_active', true)
            ->first();

        if ($owner === null || ! Hash::check($password, (string) $owner->password)) {
            RateLimiter::hit($key, 60);
            throw new ReturnNotAllowed(__('pos::messages.errors.invalid_manager_credentials'));
        }

        RateLimiter::clear($key);

        return $owner;
    }
}
