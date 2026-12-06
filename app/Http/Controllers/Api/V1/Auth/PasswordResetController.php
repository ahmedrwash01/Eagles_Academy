<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Auth;

use App\Modules\Coaches\Models\Coach;
use App\Modules\Players\Models\Guardian;
use App\Modules\Players\Models\Player;
use App\Modules\Players\Rules\EgyptianMobile;
use App\Modules\Players\Support\PhoneNormalizer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

final class PasswordResetController
{
    public function forgot(Request $request): JsonResponse
    {
        if ($request->filled('phone')) {
            $request->merge([
                'phone' => PhoneNormalizer::normalize((string) $request->input('phone')),
            ]);
        }

        $validated = $request->validate([
            'phone' => ['required', 'string', new EgyptianMobile()],
        ]);

        $phone = (string) $validated['phone'];
        $account = $this->findAccountByPhone($phone);

        if ($account !== null) {
            $code = (string) random_int(100000, 999999);
            Cache::put($this->cacheKey($phone), [
                'hash' => Hash::make($code),
                'attempts' => 0,
            ], now()->addMinutes(10));
        }

        return response()->json([
            'data' => [
                'sent' => true,
                'message' => app()->getLocale() === 'en'
                    ? 'If this mobile number is registered, a verification code has been sent.'
                    : 'إذا كان رقم الموبايل مسجلاً، فقد تم إرسال كود التحقق.',
            ],
        ]);
    }

    public function reset(Request $request): JsonResponse
    {
        if ($request->filled('phone')) {
            $request->merge([
                'phone' => PhoneNormalizer::normalize((string) $request->input('phone')),
            ]);
        }

        $validated = $request->validate([
            'phone' => ['required', 'string', new EgyptianMobile()],
            'code' => ['required', 'string', 'digits:6'],
            'password' => ['required', 'string', 'min:6', 'max:100'],
        ]);

        $phone = (string) $validated['phone'];
        $cacheKey = $this->cacheKey($phone);
        /** @var array{hash: string, attempts: int}|null $entry */
        $entry = Cache::get($cacheKey);

        if ($entry === null || $entry['attempts'] >= 5 || ! Hash::check((string) $validated['code'], $entry['hash'])) {
            if ($entry !== null) {
                $entry['attempts']++;
                Cache::put($cacheKey, $entry, now()->addMinutes(10));
            }

            throw ValidationException::withMessages([
                'code' => [app()->getLocale() === 'en'
                    ? 'Invalid or expired verification code.'
                    : 'كود التحقق غير صحيح أو منتهي الصلاحية.'],
            ]);
        }

        $account = $this->findAccountByPhone($phone);
        if ($account === null) {
            throw ValidationException::withMessages([
                'phone' => [app()->getLocale() === 'en'
                    ? 'Account not found.'
                    : 'الحساب غير موجود.'],
            ]);
        }

        if ($account instanceof Guardian) {
            $account->forceFill([
                'password' => (string) $validated['password'],
                'must_change_password' => false,
            ])->save();
            $account->tokens()->delete();
        } elseif ($account instanceof Player) {
            $account->forceFill([
                'player_password' => (string) $validated['password'],
                'player_must_change_password' => false,
            ])->save();
            $account->tokens()->delete();
        } elseif ($account instanceof Coach && $account->user !== null) {
            $account->user->forceFill([
                'password' => (string) $validated['password'],
                'must_change_password' => false,
            ])->save();
            $account->user->tokens()->delete();
        }

        Cache::forget($cacheKey);

        return response()->json([
            'data' => [
                'reset' => true,
                'message' => app()->getLocale() === 'en'
                    ? 'Password updated successfully.'
                    : 'تم تحديث كلمة المرور بنجاح.',
            ],
        ]);
    }

    private function findAccountByPhone(string $phone): Guardian|Player|Coach|null
    {
        return Guardian::query()->where('phone', $phone)->first()
            ?? Player::query()->where('player_phone', $phone)->where('can_login', true)->first()
            ?? Coach::query()->with('user')->where('phone', $phone)->first();
    }

    private function cacheKey(string $phone): string
    {
        return 'mobile_pwd_reset:'.$phone;
    }
}
