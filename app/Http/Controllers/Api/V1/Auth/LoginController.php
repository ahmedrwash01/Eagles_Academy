<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Auth;

use App\Http\Api\V1\Support\MobileUserPayload;
use App\Modules\Coaches\Models\Coach;
use App\Modules\Players\Models\Guardian;
use App\Modules\Players\Models\Player;
use App\Modules\Players\Rules\EgyptianMobile;
use App\Modules\Players\Support\PhoneNormalizer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

final class LoginController
{
    public function __invoke(Request $request): JsonResponse
    {
        if ($request->filled('phone')) {
            $request->merge([
                'phone' => PhoneNormalizer::normalize((string) $request->input('phone')),
            ]);
        }

        $validated = $request->validate([
            'phone' => ['required', 'string', new EgyptianMobile()],
            'password' => ['required', 'string'],
            'role' => ['required', 'in:parent,player,coach'],
        ]);

        $phone = (string) $validated['phone'];
        $password = (string) $validated['password'];
        $role = (string) $validated['role'];

        return match ($role) {
            'parent' => $this->loginParent($phone, $password),
            'player' => $this->loginPlayer($phone, $password),
            'coach' => $this->loginCoach($phone, $password),
        };
    }

    private function loginParent(string $phone, string $password): JsonResponse
    {
        $guardian = Guardian::query()->where('phone', $phone)->first();

        if ($guardian === null || $guardian->password === null || ! Hash::check($password, $guardian->password)) {
            $this->failLogin($phone, 'parent');
        }

        $token = $guardian->createToken('mobile-parent', ['role:parent'])->plainTextToken;

        return response()->json([
            'data' => [
                'token' => $token,
                'user' => MobileUserPayload::forGuardian($guardian),
            ],
        ]);
    }

    private function loginPlayer(string $phone, string $password): JsonResponse
    {
        $player = Player::withoutGlobalScopes()->where('player_phone', $phone)->first();

        if ($player === null) {
            $this->failLogin($phone, 'player');
        }

        if (! $player->can_login) {
            throw ValidationException::withMessages([
                'phone' => [app()->getLocale() === 'en'
                    ? 'Player app login is not enabled for this account.'
                    : 'دخول اللاعب للتطبيق غير مفعّل لهذا الحساب.'],
            ]);
        }

        if ($player->player_password === null || ! Hash::check($password, $player->player_password)) {
            $this->failLogin($phone, 'player');
        }

        $token = $player->createToken('mobile-player', ['role:player'])->plainTextToken;

        return response()->json([
            'data' => [
                'token' => $token,
                'user' => MobileUserPayload::forPlayer($player),
            ],
        ]);
    }

    private function loginCoach(string $phone, string $password): JsonResponse
    {
        $coach = Coach::withoutGlobalScopes()->with('user')->where('phone', $phone)->first();
        $user = $coach?->user;

        if ($coach === null || $user === null || ! Hash::check($password, $user->password)) {
            $this->failLogin($phone, 'coach');
        }

        if (! $user->is_active) {
            return response()->json([
                'message' => app()->getLocale() === 'en'
                    ? 'Your coach account is suspended.'
                    : 'تم إيقاف حساب المدرب الخاص بك.',
            ], 403);
        }

        $token = $user->createToken('mobile-coach', ['role:coach'])->plainTextToken;

        return response()->json([
            'data' => [
                'token' => $token,
                'user' => MobileUserPayload::forCoach($user),
            ],
        ]);
    }

    private function failLogin(string $phone, string $attemptedRole): never
    {
        $otherRoleExists = match ($attemptedRole) {
            'parent' => Player::withoutGlobalScopes()->where('player_phone', $phone)->exists()
                || Coach::withoutGlobalScopes()->where('phone', $phone)->exists(),
            'player' => Guardian::query()->where('phone', $phone)->exists()
                || Coach::withoutGlobalScopes()->where('phone', $phone)->exists(),
            'coach' => Guardian::query()->where('phone', $phone)->exists()
                || Player::withoutGlobalScopes()->where('player_phone', $phone)->exists(),
            default => false,
        };

        if ($otherRoleExists) {
            throw ValidationException::withMessages([
                'role' => [app()->getLocale() === 'en'
                    ? 'This mobile number is registered under a different account type.'
                    : 'رقم الموبايل مسجل بنوع حساب آخر، يرجى اختيار التبويب الصحيح.'],
            ]);
        }

        throw ValidationException::withMessages([
            'phone' => [app()->getLocale() === 'en'
                ? 'Wrong mobile number or password.'
                : 'رقم الموبايل أو كلمة المرور غير صحيحة.'],
        ]);
    }
}
