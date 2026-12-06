<?php

declare(strict_types=1);

use App\Modules\Academy\Models\Branch;
use App\Modules\Access\Models\User;
use App\Modules\Activity\Models\ActivityEntry;
use App\Modules\Billing\Enums\PaymentMethod;
use App\Modules\Billing\Enums\PaymentPurpose;
use App\Modules\Billing\Enums\PaymentSource;
use App\Modules\Billing\Enums\PaymentStatus;
use App\Modules\Billing\Events\PaymentConfirmed;
use App\Modules\Billing\Models\Payment;
use App\Modules\Players\Events\PlayerActivated;
use App\Modules\Players\Models\Player;
use App\Modules\Settings\Enums\SettingKey;
use App\Modules\Settings\Services\SettingsRepository;

it('records activity only when authenticated and ignores app payments', function (): void {
    $branch = Branch::query()->create(['name_ar' => 'الفرع', 'name_en' => 'Main', 'is_active' => true]);
    $owner = User::factory()->create(['is_owner' => true, 'branch_id' => $branch->id]);
    $player = Player::factory()->create(['branch_id' => $branch->id]);

    event(new PlayerActivated($player));
    expect(ActivityEntry::query()->count())->toBe(0);

    $this->actingAs($owner);
    event(new PlayerActivated($player));
    expect(ActivityEntry::query()->where('action', 'players.activated')->count())->toBe(1);

    $appPayment = Payment::query()->create([
        'branch_id' => $branch->id,
        'player_id' => $player->id,
        'purpose' => PaymentPurpose::Subscription,
        'amount' => '500.00',
        'method' => PaymentMethod::Card,
        'status' => PaymentStatus::Confirmed,
        'source' => PaymentSource::App,
    ]);
    event(new PaymentConfirmed($appPayment->id, $branch->id, $player->id, 'subscription', false));
    expect(ActivityEntry::query()->where('action', 'billing.payment_confirmed')->count())->toBe(0);

    $manualPayment = Payment::query()->create([
        'branch_id' => $branch->id,
        'player_id' => $player->id,
        'purpose' => PaymentPurpose::Subscription,
        'amount' => '500.00',
        'method' => PaymentMethod::Cash,
        'status' => PaymentStatus::Confirmed,
        'source' => PaymentSource::Manual,
    ]);
    event(new PaymentConfirmed($manualPayment->id, $branch->id, $player->id, 'subscription', false));
    expect(ActivityEntry::query()->where('action', 'billing.payment_confirmed')->count())->toBe(1);
});

it('displays user activity and prunes old entries', function (): void {
    $branch = Branch::query()->create(['name_ar' => 'الفرع', 'name_en' => 'Main', 'is_active' => true]);
    $owner = User::factory()->create(['is_owner' => true, 'branch_id' => $branch->id]);

    ActivityEntry::query()->create([
        'user_id' => $owner->id,
        'action' => 'settings.updated',
        'params' => ['count' => 2],
        'occurred_at' => now()->subMonths(15),
        'created_at' => now()->subMonths(15),
    ]);
    ActivityEntry::query()->create([
        'user_id' => $owner->id,
        'action' => 'settings.updated',
        'params' => ['count' => 1],
        'occurred_at' => now()->subDays(2),
        'created_at' => now()->subDays(2),
    ]);

    $this->actingAs($owner)->get(route('users.activity', $owner))
        ->assertOk();

    app(SettingsRepository::class)->set(SettingKey::ActivityRetentionMonths, 12);
    $this->artisan('activity:prune')->assertSuccessful();

    expect(ActivityEntry::query()->count())->toBe(1);
});
