<?php

declare(strict_types=1);

namespace App\Modules\Players\Actions;

use App\Modules\Players\Models\Guardian;
use Illuminate\Support\Str;

final class ResetGuardianPassword
{
    public function execute(Guardian $guardian): string
    {
        $plain = Str::password(10, symbols: false);

        $guardian->forceFill([
            'password' => $plain,
            'must_change_password' => true,
        ])->save();

        return $plain;
    }
}
