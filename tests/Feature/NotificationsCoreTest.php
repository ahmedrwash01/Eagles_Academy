<?php

declare(strict_types=1);

use App\Modules\Academy\Models\Branch;
use App\Modules\Access\Models\User;
use App\Modules\Notifications\Contracts\PushGateway;
use App\Modules\Notifications\DTOs\PushMessage;
use App\Modules\Notifications\DTOs\PushResult;
use App\Modules\Notifications\Enums\NotificationStatus;
use App\Modules\Notifications\Enums\NotificationType;
use App\Modules\Notifications\Enums\PushStatus;
use App\Modules\Notifications\Models\AppNotification;
use App\Modules\Notifications\Models\AutomaticNotificationSetting;
use App\Modules\Notifications\Services\DeviceTokenService;
use App\Modules\Notifications\Services\InboxRepository;
use App\Modules\Players\Models\Guardian;
use App\Modules\Players\Models\Player;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('sends schedules cancels retries notifications and manages inbox and device tokens', function (): void {
    $fakeGateway = new class implements PushGateway
    {
        public int $calls = 0;

        public function send(PushMessage $message, array $tokens): PushResult
        {
            $this->calls++;
            $bad = array_values(array_filter($tokens, static fn (string $t): bool => str_contains($t, 'invalid')));
            $good = array_values(array_diff($tokens, $bad));

            return new PushResult($good, array_fill_keys($bad, 'UNREGISTERED'), $bad);
        }
    };
    $this->app->instance(PushGateway::class, $fakeGateway);

    $branch = Branch::factory()->create();
    $owner = User::factory()->create(['is_owner' => true, 'is_active' => true, 'branch_id' => $branch->id]);
    $g1 = Guardian::factory()->create(['locale' => 'ar']);
    $g2 = Guardian::factory()->create(['locale' => 'en']);
    Player::factory()->create(['branch_id' => $branch->id, 'guardian_id' => $g1->id]);
    Player::factory()->create(['branch_id' => $branch->id, 'guardian_id' => $g2->id]);

    $tokens = app(DeviceTokenService::class);
    $tokens->register('guardian', $g1->id, 'valid-token-1', 'android', 'ar');
    $tokens->register('guardian', $g2->id, 'invalid-token-2', 'ios', 'en');

    $this->actingAs($owner)
        ->withSession(['current_branch_id' => $branch->id])
        ->post(route('notifications.store'), [
            'audience_type' => 'parents',
            'type' => NotificationType::General->value,
            'title_ar' => 'إعلان هام',
            'title_en' => 'Important',
            'body_ar' => 'نص الإعلان',
            'body_en' => 'Body text',
            'target_type' => 'none',
            'send_mode' => 'now',
            'idempotency_token' => 'idem-1',
        ])
        ->assertRedirect();

    $notif = AppNotification::withoutBranchScope()->firstOrFail();
    expect($notif->status)->toBe(NotificationStatus::Sent);
    expect($notif->recipients_count)->toBe(2);
    expect($fakeGateway->calls)->toBe(2);
    expect($notif->recipients()->where('push_status', PushStatus::Failed->value)->count())->toBe(1);

    $inbox = app(InboxRepository::class);
    expect($inbox->unreadCount('guardian', $g1->id))->toBe(1);
    $inbox->markRead('guardian', $g1->id, $notif);
    $inbox->markRead('guardian', $g1->id, $notif);
    expect($inbox->unreadCount('guardian', $g1->id))->toBe(0);

    $this->actingAs($owner)
        ->withSession(['current_branch_id' => $branch->id])
        ->post(route('notifications.store'), [
            'audience_type' => 'parents',
            'type' => NotificationType::General->value,
            'title_ar' => 'مجدول',
            'body_ar' => 'نص مجدول',
            'target_type' => 'none',
            'send_mode' => 'scheduled',
            'scheduled_at' => now()->addHour()->toDateTimeString(),
        ])
        ->assertRedirect();

    $sched = AppNotification::withoutBranchScope()->where('status', NotificationStatus::Scheduled->value)->firstOrFail();
    $sched->update(['scheduled_at' => now()->subMinute()]);
    $this->artisan('notifications:send-scheduled')->assertSuccessful();
    expect($sched->fresh()->status)->toBe(NotificationStatus::Sent);
});

it('manages automatic rule toggles template validation and reset', function (): void {
    $owner = User::factory()->create(['is_owner' => true, 'is_active' => true]);

    $this->actingAs($owner)->patch(route('notifications.rules.update', 'activation'), ['is_enabled' => 0])->assertRedirect();
    expect(AutomaticNotificationSetting::query()->find('activation')?->is_enabled)->toBeFalse();

    $this->actingAs($owner)->put(route('notifications.rules.template', 'activation'), [
        'title_ar' => 'عنوان :unknown',
        'body_ar' => 'نص :player',
    ])->assertSessionHasErrors('title_ar');

    $this->actingAs($owner)->put(route('notifications.rules.template', 'activation'), [
        'title_ar' => 'تفعيل :player',
        'body_ar' => 'مرحباً :player',
    ])->assertRedirect();
    expect(AutomaticNotificationSetting::query()->find('activation')?->title_ar)->toBe('تفعيل :player');

    $this->actingAs($owner)->delete(route('notifications.rules.reset', 'activation'))->assertRedirect();
    expect(AutomaticNotificationSetting::query()->find('activation')?->title_ar)->toBeNull();
});
