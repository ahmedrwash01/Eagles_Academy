<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Api\V1\Actions\RegisterPlayerFromMobile;
use App\Http\Api\V1\Support\ApiActor;
use App\Http\Api\V1\Support\MobileUserPayload;
use App\Modules\Players\Models\Guardian;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class PlayerRegistrationController
{
    public function store(Request $request, RegisterPlayerFromMobile $registrar): JsonResponse
    {
        $actor = ApiActor::resolve($request);

        if (! $actor instanceof Guardian) {
            return response()->json([
                'message' => app()->getLocale() === 'en'
                    ? 'Only guardian accounts can add a player.'
                    : 'حسابات أولياء الأمور فقط يمكنها إضافة لاعب جديد.',
            ], 403);
        }

        $validated = $request->validate($registrar->baseRules());
        $player = $registrar->createPlayer($actor, $validated, $request);

        return response()->json([
            'data' => MobileUserPayload::playerSummary($player),
        ], 201);
    }
}
