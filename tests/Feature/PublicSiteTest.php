<?php

declare(strict_types=1);

use App\Modules\Players\Enums\PlayerStatus;
use App\Modules\Players\Enums\RegistrationSource;
use App\Modules\Players\Models\Guardian;
use App\Modules\Players\Models\Player;
use Database\Seeders\PublicSiteDemoSeeder;

it('renders all 5 public website pages with real database content in Arabic and English', function (): void {
    $this->seed(PublicSiteDemoSeeder::class);

    foreach (['ar', 'en'] as $locale) {
        $this->withSession(['locale' => $locale]);

        $this->get(route('public.home'))
            ->assertOk()
            ->assertSee($locale === 'ar' ? 'كابتن كريم المنياوي' : 'Eagles Academy')
            ->assertSee($locale === 'ar' ? 'ملعب النسر الرئيسي' : 'Main Eagle Pitch');

        $this->get(route('public.about'))
            ->assertOk()
            ->assertSee($locale === 'ar' ? 'الجهاز الفني المعتمد' : 'Our Certified Coaching Staff');

        $this->get(route('public.programs'))
            ->assertOk()
            ->assertSee('850')
            ->assertSee('300');

        $this->get(route('public.news'))
            ->assertOk()
            ->assertSee($locale === 'ar' ? 'بطولة القاهرة الكبرى' : 'Greater Cairo');

        $this->get(route('public.register'))
            ->assertOk()
            ->assertSee('01001234567');

        $this->get(route('public.policy', 'privacy_policy'))
            ->assertOk()
            ->assertSee($locale === 'ar' ? 'سياسة الخصوصية' : 'Privacy Policy');
    }
});

it('persists public registration requests as pending players and guardians in the database', function (): void {
    $this->seed(PublicSiteDemoSeeder::class);

    $response = $this->from(route('public.register'))
        ->post(route('public.register.store'), [
            'player_name' => 'ياسين محمد علي',
            'birth_date' => '2016-05-10',
            'program' => 'فريق البراعم (تحت 8 سنوات)',
            'guardian_name' => 'محمد علي حسن',
            'guardian_phone' => '01055544332',
            'preferred_time' => 'بعد 5 مساءً',
            'whatsapp_opt_in' => '1',
        ]);

    $response->assertRedirect(route('public.register'))
        ->assertSessionHas('public_registration_success');

    $guardian = Guardian::query()->where('phone', '01055544332')->first();
    expect($guardian)->not->toBeNull()
        ->and($guardian->name)->toBe('محمد علي حسن');

    $player = Player::withoutGlobalScopes()->where('guardian_id', $guardian->id)->first();
    expect($player)->not->toBeNull()
        ->and($player->name)->toBe('ياسين محمد علي')
        ->and($player->status)->toBe(PlayerStatus::Pending)
        ->and($player->registered_via)->toBe(RegistrationSource::Manual);
});
