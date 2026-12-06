<?php

declare(strict_types=1);

namespace App\Http\Api\V1\Support;

use App\Modules\Access\Models\User;
use App\Modules\Players\Models\Guardian;
use App\Modules\Players\Models\Player;
use Illuminate\Http\Request;

final class ApiActor
{
    public static function resolve(Request $request): User|Guardian|Player|null
    {
        /** @var User|Guardian|Player|null $actor */
        $actor = $request->user();

        return $actor;
    }
}
