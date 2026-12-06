<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Auth;

use App\Http\Api\V1\Actions\RegisterPlayerFromMobile;
use App\Http\Api\V1\Support\MobileUserPayload;
use App\Modules\Players\Models\Guardian;
use App\Modules\Players\Rules\EgyptianMobile;
use App\Modules\Players\Support\PhoneNormalizer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

final class RegisterController
{
    public function __invoke(Request $request, RegisterPlayerFromMobile $registrar): JsonResponse
    {
        if ($request->filled('parent_phone')) {
            $request->merge([
                'parent_phone' => PhoneNormalizer::normalize((string) $request->input('parent_phone')),
            ]);
        }

        $validated = $request->validate(array_merge($registrar->baseRules(), [
            'parent_name' => ['nullable', 'string', 'min:2', 'max:80'],
            'parent_phone' => [
                'required',
                'string',
                new EgyptianMobile(),
                Rule::unique('guardians', 'phone'),
            ],
            'password' => ['required', 'string', 'min:6', 'max:100'],
        ]), [
            'parent_phone.unique' => app()->getLocale() === 'en'
                ? 'Already registered. Please sign in instead.'
                : 'رقم ولي الأمر مسجل بالفعل، يرجى تسجيل الدخول.',
        ]);

        /** @var Guardian $guardian */
        $guardian = DB::transaction(function () use ($validated, $request, $registrar): Guardian {
            $guardian = Guardian::query()->create([
                'name' => trim((string) ($validated['parent_name'] ?? $validated['player_name'])),
                'phone' => (string) $validated['parent_phone'],
                'password' => (string) $validated['password'],
                'must_change_password' => false,
            ]);

            $registrar->createPlayer($guardian, $validated, $request);

            return $guardian;
        });

        $token = $guardian->createToken('mobile-parent', ['role:parent'])->plainTextToken;

        return response()->json([
            'data' => [
                'token' => $token,
                'user' => MobileUserPayload::forGuardian($guardian),
            ],
        ], 201);
    }
}
