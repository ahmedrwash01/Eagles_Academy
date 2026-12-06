<?php

declare(strict_types=1);

namespace App\Modules\Coaches\Actions;

use App\Modules\Coaches\Models\Coach;
use Illuminate\Support\Str;

final class ResetCoachPassword
{
    public function execute(Coach $coach): string
    {
        $user = $coach->user;
        if ($user === null) {
            return '';
        }

        $plainPassword = Str::random(10);
        $user->update(['password' => $plainPassword]);

        return $plainPassword;
    }
}
