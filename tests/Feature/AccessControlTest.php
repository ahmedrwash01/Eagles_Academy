<?php

declare(strict_types=1);

use App\Modules\Access\Enums\PageKey;
use App\Modules\Access\Models\User;
use App\Modules\Access\Models\UserPageAccess;
use App\Modules\Access\Services\AccessService;

test('owner sees all pages in sidebar and can access every route', function (): void {
    $owner = User::query()->create([
        'name' => 'خالد عبد الرحمن',
        'username' => 'academy.eagles',
        'password' => 'secret-password',
        'job_title' => 'Academy Manager',
        'is_owner' => true,
        'is_active' => true,
    ]);

    $access = app(AccessService::class);
    expect($access->accessiblePages($owner))->toHaveCount(16);

    $home = $this->actingAs($owner)->get(route('dashboard.home'));
    $home->assertOk();

    foreach (PageKey::cases() as $page) {
        $home->assertSee(__($page->labelKey()));
        $this->actingAs($owner)->followingRedirects()->get(route($page->routeName()))->assertOk();
    }
});

test('restricted user sees only granted pages and receives 403 on forbidden urls', function (): void {
    $staff = User::query()->create([
        'name' => 'Coach Staff',
        'username' => 'coach.staff',
        'password' => 'secret-password',
        'is_owner' => false,
        'is_active' => true,
    ]);

    UserPageAccess::query()->create(['user_id' => $staff->id, 'page' => PageKey::Home]);
    UserPageAccess::query()->create(['user_id' => $staff->id, 'page' => PageKey::Players]);

    $home = $this->actingAs($staff)->get(route('dashboard.home'));
    $home->assertOk();
    $home->assertSee(__('shared::navigation.pages.home'));
    $home->assertSee(__('shared::navigation.pages.players'));
    $home->assertDontSee(__('shared::navigation.pages.finance'));
    $home->assertDontSee(__('shared::navigation.groups.finance'));

    $this->actingAs($staff)->get(route(PageKey::Players->routeName()))->assertOk();
    $this->actingAs($staff)->get(route(PageKey::Users->routeName()))->assertForbidden();
    $this->actingAs($staff)->get(route(PageKey::Finance->routeName()))->assertForbidden();
});

test('guests are redirected to login when accessing protected routes', function (): void {
    $this->get(route('dashboard.home'))->assertRedirect(route('auth.login'));
    $this->get(route(PageKey::Players->routeName()))->assertRedirect(route('auth.login'));
});
