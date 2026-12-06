<?php

declare(strict_types=1);

use App\Modules\Academy\Models\Branch;
use App\Modules\Academy\Models\Team;
use App\Modules\Access\Models\User;
use App\Modules\Billing\Actions\RecordPayment;
use App\Modules\Billing\Enums\PaymentAccountType;
use App\Modules\Billing\Enums\PaymentMethod;
use App\Modules\Billing\Enums\PaymentPurpose;
use App\Modules\Billing\Enums\PaymentSource;
use App\Modules\Billing\Models\PaymentAccount;
use App\Modules\Coaches\Models\Coach;
use App\Modules\Lineup\Actions\SaveLineup;
use App\Modules\Lineup\Enums\Formation;
use App\Modules\Notifications\Models\AutomaticNotificationSetting;
use App\Modules\Players\Models\Player;
use App\Modules\Settings\Enums\SettingKey;
use App\Modules\Settings\Services\AppConfigRepository;
use App\Modules\Settings\Services\SettingsRepository;
use App\Modules\Training\Enums\LineupStatus;
use App\Modules\Training\Models\Fixture;

it('filters enabled app payment accounts and builds AppConfigRepository payload', function (): void {
    $branch = Branch::query()->create(['name_ar' => 'الفرع', 'name_en' => 'Main', 'is_active' => true]);
    $owner = User::factory()->create(['is_owner' => true, 'branch_id' => $branch->id]);
    PaymentAccount::factory()->create(['type' => PaymentAccountType::Wallet, 'is_active' => true, 'show_in_app' => true, 'created_by' => $owner->id]);

    $settings = app(SettingsRepository::class);
    $settings->set(SettingKey::AcceptCashAtAcademy, false);

    $config = app(AppConfigRepository::class)->get();
    expect($config)->toHaveKeys([
        'app_default_locale',
        'min_app_version',
        'maintenance',
        'splash',
        'about_app',
        'registration_age',
        'kit_sizes',
        'payment_accounts',
        'accept_cash_at_academy',
        'proof_rules',
        'branches',
    ])->and($config['accept_cash_at_academy'])->toBeFalse()
        ->and($config['payment_accounts'])->toHaveCount(1);
});

it('syncs notification rules, enforces cash setting, and guards coach lineup publishing', function (): void {
    $branch = Branch::query()->create(['name_ar' => 'الفرع', 'name_en' => 'Main', 'is_active' => true]);
    $owner = User::factory()->create(['is_owner' => true, 'branch_id' => $branch->id]);
    PaymentAccount::factory()->create(['type' => PaymentAccountType::Wallet, 'is_active' => true, 'show_in_app' => true, 'created_by' => $owner->id]);

    $this->actingAs($owner)->put(route('settings.academy.update'), [
        'subscription_due_mode' => 'fixed_day',
        'subscription_due_day' => 10,
        'grace_days' => 5,
        'auto_suspend_days' => 14,
        'sibling_discount_percent' => 10,
        'freeze_max_days' => 30,
        'freezes_per_season' => 1,
        'reminder_days_before' => 3,
        'week_starts_on' => 6,
        'pitch_open_time' => '10:00',
        'pitch_close_time' => '22:00',
        'default_session_minutes' => 90,
        'attendance_lookback_days' => 14,
        'rating_deadline_day' => 28,
        'activity_retention_months' => 12,
        'renewal_generate_days_before' => 5,
        'season_start_month' => 9,
        'attendance_reminder_after_minutes' => 30,
        'training_reminder_hours_before' => 24,
        'late_reminder_interval_days' => 3,
        'coach_can_publish_lineup' => 0,
        'notify_subscription_due' => 0,
        'notify_absence' => 1,
        'accept_cash_at_academy' => 0,
    ])->assertRedirect(route('settings.index'));

    expect(AutomaticNotificationSetting::query()->find('subscription_due')?->is_enabled)->toBeFalse()
        ->and(AutomaticNotificationSetting::query()->find('absence')?->is_enabled)->toBeTrue();

    $recorder = app(RecordPayment::class);
    expect(fn () => $recorder->execute(PaymentPurpose::Subscription, '500.00', PaymentMethod::Cash, PaymentSource::App))
        ->toThrow(DomainException::class);

    $manual = $recorder->execute(PaymentPurpose::Subscription, '500.00', PaymentMethod::Cash, PaymentSource::Manual);
    expect($manual->id)->toBeInt();

    $coachUser = User::factory()->create(['branch_id' => $branch->id]);
    Coach::factory()->create(['branch_id' => $branch->id, 'user_id' => $coachUser->id]);
    $team = Team::factory()->create(['branch_id' => $branch->id]);
    $fixture = Fixture::factory()->create(['branch_id' => $branch->id, 'team_id' => $team->id]);

    $saveLineup = app(SaveLineup::class);
    expect(fn () => $saveLineup->execute($fixture, Formation::FourThreeThree, [], [], LineupStatus::Published, $fixture->lineup_version, $coachUser->id))
        ->toThrow(DomainException::class);

    $draft = $saveLineup->execute($fixture, Formation::FourThreeThree, [], [], LineupStatus::Draft, $fixture->lineup_version, $coachUser->id);
    expect($draft->lineup_status)->toBe(LineupStatus::Draft);
});

it('guards kit size removal, last active branch, and owner branch switching', function (): void {
    $branch1 = Branch::query()->create(['name_ar' => 'الأول', 'name_en' => 'First', 'is_active' => true]);
    $branch2 = Branch::query()->create(['name_ar' => 'الثاني', 'name_en' => 'Second', 'is_active' => true]);
    $owner = User::factory()->create(['is_owner' => true, 'branch_id' => $branch1->id]);
    $staff = User::factory()->create(['branch_id' => $branch1->id]);

    Player::factory()->create(['branch_id' => $branch1->id, 'kit_size' => 10]);

    $this->actingAs($owner)->put(route('settings.app.update'), [
        'registration_min_age' => 4,
        'registration_max_age' => 17,
        'kit_sizes' => '8,12,14',
        'app_default_locale' => 'ar',
        'min_app_version' => '1.0.0',
    ])->assertSessionHasErrors('app');

    $this->actingAs($owner)->post(route('settings.branches.toggle', $branch2))->assertRedirect();
    $this->actingAs($owner)->post(route('settings.branches.toggle', $branch1))->assertSessionHasErrors('branch');

    $this->actingAs($staff)->post(route('branch.switch'), ['branch_id' => $branch1->id])->assertForbidden();
    $this->actingAs($owner)->post(route('branch.switch'), ['branch_id' => $branch1->id])->assertSessionHas('branch_id', $branch1->id);
    expect(app(SettingsRepository::class)->intList(SettingKey::KitSizes))->toContain(10);
});
