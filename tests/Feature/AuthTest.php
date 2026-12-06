<?php

declare(strict_types=1);

use App\Modules\Access\Enums\PageKey;
use App\Modules\Access\Models\User;
use App\Modules\Access\Models\UserPageAccess;
use Illuminate\Support\Facades\RateLimiter;

test('user can log in with valid username and password', function (): void {
    $user = User::query()->create([
        'name' => 'خالد عبد الرحمن',
        'username' => 'academy.eagles',
        'password' => 'secret-password',
        'job_title' => 'Academy Manager',
        'is_owner' => true,
        'is_active' => true,
    ]);

    $response = $this->post(route('auth.login.store'), [
        'username' => 'academy.eagles',
        'password' => 'secret-password',
    ]);

    $response->assertRedirect(route('dashboard.home'));
    $this->assertAuthenticatedAs($user);
    expect($user->fresh()?->last_login_at)->not->toBeNull();
});

test('invalid login gives generic error without revealing username existence', function (): void {
    User::query()->create([
        'name' => 'Coach',
        'username' => 'coach.one',
        'password' => 'secret-password',
        'is_active' => true,
    ]);

    $wrongPass = $this->from(route('auth.login'))->post(route('auth.login.store'), [
        'username' => 'coach.one',
        'password' => 'wrong-password',
    ]);

    $unknownUser = $this->from(route('auth.login'))->post(route('auth.login.store'), [
        'username' => 'does.not.exist',
        'password' => 'wrong-password',
    ]);

    $wrongPass->assertSessionHasErrors('username');
    $unknownUser->assertSessionHasErrors('username');
    expect(session('errors')->first('username'))->toBe(__('auth::messages.failed'));
    $this->assertGuest();
});

test('inactive user cannot log in', function (): void {
    User::query()->create([
        'name' => 'Disabled User',
        'username' => 'disabled.user',
        'password' => 'secret-password',
        'is_active' => false,
    ]);

    $response = $this->from(route('auth.login'))->post(route('auth.login.store'), [
        'username' => 'disabled.user',
        'password' => 'secret-password',
    ]);

    $response->assertSessionHasErrors('username');
    $this->assertGuest();
});

test('deactivated logged-in user is logged out on next request', function (): void {
    $user = User::query()->create([
        'name' => 'Active User',
        'username' => 'active.user',
        'password' => 'secret-password',
        'is_active' => true,
    ]);
    UserPageAccess::query()->create(['user_id' => $user->id, 'page' => PageKey::Home]);

    $this->actingAs($user);
    $user->update(['is_active' => false]);

    $response = $this->get(route('dashboard.home'));

    $response->assertRedirect(route('auth.login'));
    $this->assertGuest();
});

test('login is throttled after five failed attempts per username and ip', function (): void {
    $key = 'throttle.user|127.0.0.1';
    RateLimiter::clear($key);

    for ($i = 0; $i < 5; $i++) {
        $this->post(route('auth.login.store'), [
            'username' => 'throttle.user',
            'password' => 'wrong',
        ])->assertSessionHasErrors('username');
    }

    $blocked = $this->post(route('auth.login.store'), [
        'username' => 'throttle.user',
        'password' => 'wrong',
    ]);

    $blocked->assertSessionHasErrors('username');
    expect(session('errors')->first('username'))->not->toBe(__('auth::messages.failed'));
});

test('authenticated user can log out via post', function (): void {
    $user = User::query()->create([
        'name' => 'Owner',
        'username' => 'owner.logout',
        'password' => 'secret-password',
        'is_owner' => true,
    ]);

    $response = $this->actingAs($user)->post(route('auth.logout'));

    $response->assertRedirect(route('auth.login'));
    $this->assertGuest();
});
