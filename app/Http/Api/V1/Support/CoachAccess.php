<?php

declare(strict_types=1);

namespace App\Http\Api\V1\Support;

use App\Modules\Access\Models\User;
use App\Modules\Coaches\Models\Coach;
use Illuminate\Http\Request;

final class CoachAccess
{
    public static function resolveCoach(Request $request): Coach
    {
        $actor = ApiActor::resolve($request);
        abort_if($actor === null, 401, __('Unauthenticated.'));

        if (! $actor instanceof User || ! $actor->is_active) {
            abort(403, app()->getLocale() === 'en'
                ? 'Coach access required.'
                : 'هذا الإجراء متاح لحسابات المدربين فقط.');
        }

        $coach = Coach::withoutBranchScope()
            ->with('teams')
            ->where('user_id', $actor->id)
            ->first();

        abort_if($coach === null, 403, app()->getLocale() === 'en'
            ? 'Coach profile not found.'
            : 'ملف المدرب غير موجود.');

        return $coach;
    }
}
