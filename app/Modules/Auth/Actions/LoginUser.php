<?php

declare(strict_types=1);

namespace App\Modules\Auth\Actions;

use App\Modules\Access\Models\User;
use App\Modules\Auth\Http\Requests\LoginRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

final readonly class LoginUser
{
    public function execute(LoginRequest $request): void
    {
        $key = $request->throttleKey();
        $maxAttempts = (int) config('academy.auth.max_attempts', 5);
        $decaySeconds = (int) config('academy.auth.decay_seconds', 60);

        if (RateLimiter::tooManyAttempts($key, $maxAttempts)) {
            $seconds = RateLimiter::availableIn($key);

            throw ValidationException::withMessages([
                'username' => __('auth::messages.throttle', ['seconds' => $seconds]),
            ]);
        }

        $credentials = [
            'username' => (string) $request->string('username'),
            'password' => (string) $request->string('password'),
            'is_active' => true,
        ];

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            RateLimiter::hit($key, $decaySeconds);

            throw ValidationException::withMessages([
                'username' => __('auth::messages.failed'),
            ]);
        }

        RateLimiter::clear($key);
        $request->session()->regenerate();

        $user = Auth::user();
        if ($user instanceof User) {
            $user->forceFill(['last_login_at' => now()])->save();
        }
    }
}
