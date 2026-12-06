<?php

declare(strict_types=1);

use App\Modules\Access\Database\Seeders\OwnerSeeder;
use App\Modules\Access\Models\User;

test('default locale is arabic rtl and can be switched to english ltr', function (): void {
    $loginAr = $this->get(route('auth.login'));
    $loginAr->assertOk();
    $loginAr->assertSee('lang="ar"', false);
    $loginAr->assertSee('dir="rtl"', false);

    $this->from(route('auth.login'))
        ->post(route('shared.locale.switch'), ['locale' => 'en'])
        ->assertRedirect(route('auth.login'));

    $loginEn = $this->get(route('auth.login'));
    $loginEn->assertOk();
    $loginEn->assertSee('lang="en"', false);
    $loginEn->assertSee('dir="ltr"', false);
});

test('design system route is available only in local environment', function (): void {
    $this->get(route('shared.design-system'))->assertNotFound();

    app()->detectEnvironment(fn (): string => 'local');

    $this->get(route('shared.design-system'))
        ->assertOk()
        ->assertSee(__('shared::design_system.title'));
});

test('owner seeder creates owner from config and fails when password is missing', function (): void {
    config()->set('academy.seed_owner_password', null);

    expect(fn () => (new OwnerSeeder)->run())->toThrow(RuntimeException::class);

    config()->set('academy.seed_owner_password', 'owner-pass-123');
    (new OwnerSeeder)->run();

    $owner = User::query()->where('username', 'academy.eagles')->first();
    expect($owner)->not->toBeNull()
        ->and($owner?->name)->toBe('خالد عبد الرحمن')
        ->and($owner?->is_owner)->toBeTrue()
        ->and($owner?->is_active)->toBeTrue();
});
