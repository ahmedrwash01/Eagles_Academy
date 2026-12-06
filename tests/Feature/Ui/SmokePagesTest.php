<?php

declare(strict_types=1);

use App\Modules\Academy\Models\Branch;
use App\Modules\Access\Models\User;

it('renders every main page in Arabic and English without leaked keys or errors', function (): void {
    $branch = Branch::query()->create(['name_ar' => 'الفرع الرئيسي', 'name_en' => 'Main Branch', 'is_active' => true]);
    $owner = User::factory()->create(['is_owner' => true, 'branch_id' => $branch->id]);

    $routes = [
        'dashboard.home',
        'players.index',
        'coaches.index',
        'schedule.index',
        'private-bookings.index',
        'attendance.index',
        'lineup.index',
        'subscriptions.index',
        'pos.index',
        'finance.index',
        'content.index',
        'academy-pages.index',
        'banners.index',
        'notifications.index',
        'users.index',
        'settings.index',
    ];

    foreach (['ar' => 'rtl', 'en' => 'ltr'] as $locale => $dir) {
        $this->actingAs($owner)->post(route('shared.locale.switch'), ['locale' => $locale]);
        app()->setLocale($locale);

        foreach ($routes as $name) {
            $response = $this->actingAs($owner)->followingRedirects()->get(route($name));
            $response->assertOk();

            $html = $response->getContent() ?: '';
            expect($html)->toContain("lang=\"{$locale}\"")
                ->and($html)->toContain("dir=\"{$dir}\"")
                ->and($html)->not->toContain('[object Object]')
                ->and($html)->not->toMatch('/[a-z-]+::messages\.[a-z_]+/');
        }
    }
});
