<?php

declare(strict_types=1);

namespace App\Modules\Access\Actions;

use App\Modules\Access\Models\User;

final class ChangeOwnPassword
{
    public function handle(User $user, string $newPassword): void
    {
        $user->update([
            'password' => $newPassword,
            'must_change_password' => false,
            'password_changed_at' => now(),
        ]);
    }
}
