<?php

declare(strict_types=1);

use App\Modules\Academy\Models\Branch;
use App\Modules\Academy\Models\Competition;
use App\Modules\Academy\Models\Team;
use App\Modules\AcademyPages\Models\AcademyItem;
use App\Modules\AcademyPages\Models\AcademySection;
use App\Modules\Banners\Enums\BannerAudience;
use App\Modules\Banners\Enums\BannerTarget;
use App\Modules\Banners\Models\Banner;
use App\Modules\Complaints\Models\Complaint;
use App\Modules\Content\Enums\NewsStatus;
use App\Modules\Content\Models\NewsPost;
use App\Modules\Forum\Enums\EventStatus;
use App\Modules\Forum\Models\ForumEvent;
use App\Modules\Notifications\Enums\NotificationStatus;
use App\Modules\Notifications\Enums\NotificationType;
use App\Modules\Notifications\Enums\PushStatus;
use App\Modules\Notifications\Models\AppNotification;
use App\Modules\Notifications\Models\AppNotificationRecipient;
use App\Modules\Players\Models\Guardian;
use App\Modules\Players\Models\Player;
use App\Modules\Training\Models\Pitch;
use App\Modules\Trips\Enums\TripStatus;
use App\Modules\Trips\Models\Trip;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('serves banners with view/click tracking, news, trips, tournaments, and academy info', function (): void {
    $branch = Branch::factory()->create(['is_active' => true]);
    $team = Team::factory()->create(['branch_id' => $branch->id]);
    Pitch::factory()->create(['branch_id' => $branch->id]);

    $banner = Banner::factory()->create([
        'is_visible' => true,
        'audience' => BannerAudience::All,
        'target_type' => BannerTarget::AppScreen,
        'target_value' => '/trips',
        'starts_on' => now('Africa/Cairo')->subDay()->toDateString(),
        'ends_on' => now('Africa/Cairo')->addDay()->toDateString(),
        'views_count' => 0,
        'clicks_count' => 0,
    ]);

    NewsPost::factory()->create([
        'status' => NewsStatus::Published,
        'published_at' => now()->subHour(),
    ]);

    Trip::factory()->create([
        'branch_id' => $branch->id,
        'status' => TripStatus::Published,
        'starts_on' => now('Africa/Cairo')->addWeek()->toDateString(),
        'seats_total' => 20,
    ]);

    $comp = Competition::factory()->create(['is_published' => true]);
    $comp->teams()->attach($team->id);

    $about = AcademySection::factory()->create([
        'key' => 'about',
        'is_visible' => true,
        'title_en' => 'About Al-Nosour',
    ]);
    AcademyItem::factory()->create([
        'section_id' => $about->id,
        'title_en' => 'Our Story',
    ]);

    ForumEvent::factory()->create([
        'branch_id' => $branch->id,
        'status' => EventStatus::Published,
        'starts_at' => now('Africa/Cairo')->addDays(3)->utc(),
    ]);

    $this->getJson('/api/v1/academy/banners')
        ->assertOk()
        ->assertJsonPath('data.0.id', (string) $banner->id)
        ->assertJsonPath('data.0.link.type', 'route');

    $this->postJson("/api/v1/academy/banners/{$banner->id}/click")
        ->assertOk()
        ->assertJsonStructure(['message']);

    expect($banner->fresh()->views_count)->toBe(1)
        ->and($banner->fresh()->clicks_count)->toBe(1);

    $this->getJson('/api/v1/academy/news')->assertOk()->assertJsonCount(1, 'data');
    $this->getJson('/api/v1/academy/trips')->assertOk()->assertJsonPath('data.0.seats_left', 20);
    $this->getJson('/api/v1/academy/tournaments')->assertOk()->assertJsonCount(1, 'data.competitions');
    $this->getJson('/api/v1/academy/info/articles/about', ['Accept-Language' => 'en'])
        ->assertOk()
        ->assertJsonPath('data.title', 'About Al-Nosour');
    $this->getJson('/api/v1/academy/info/pitches')->assertOk()->assertJsonCount(1, 'data');
    $this->getJson('/api/v1/academy/info/events')->assertOk()->assertJsonCount(1, 'data');
});

it('submits complaints with idempotency and lists/reads notifications', function (): void {
    $branch = Branch::factory()->create(['is_active' => true]);
    $guardian = Guardian::factory()->create(['phone' => '01099991111']);
    Player::factory()->create(['branch_id' => $branch->id, 'guardian_id' => $guardian->id]);

    $token = $guardian->createToken('mobile-parent', ['role:parent'])->plainTextToken;

    $complaintRes = $this->withToken($token)
        ->withHeader('Idempotency-Key', 'comp-1')
        ->postJson('/api/v1/academy/complaints', [
            'category' => 'schedule',
            'message' => 'Training started 20 minutes late today.',
        ])
        ->assertCreated();

    $ticket = (string) $complaintRes->json('data.ticket');
    expect($ticket)->toStartWith('NS-')
        ->and(Complaint::withoutBranchScope()->where('reference', $ticket)->exists())->toBeTrue();

    // Same Idempotency-Key returns same ticket
    $this->withToken($token)
        ->withHeader('Idempotency-Key', 'comp-1')
        ->postJson('/api/v1/academy/complaints', [
            'category' => 'schedule',
            'message' => 'Training started 20 minutes late today.',
        ])
        ->assertCreated()
        ->assertJsonPath('data.ticket', $ticket);

    $notification = AppNotification::withoutBranchScope()->create([
        'branch_id' => $branch->id,
        'kind' => 'manual',
        'type' => NotificationType::General,
        'title_ar' => 'إشعار تجريبي',
        'title_en' => 'Test notification',
        'body_ar' => 'محتوى الإشعار',
        'body_en' => 'Notification body',
        'target_type' => 'route',
        'target_value' => '/home',
        'audience_type' => 'guardian',
        'audience_label' => ['key' => 'all', 'params' => []],
        'status' => NotificationStatus::Sent,
        'sent_at' => now(),
        'recipients_count' => 1,
    ]);

    $recipient = AppNotificationRecipient::query()->create([
        'notification_id' => $notification->id,
        'recipient_type' => $guardian->getMorphClass(),
        'recipient_id' => $guardian->id,
        'locale' => 'en',
        'push_status' => PushStatus::Sent,
    ]);

    $this->withToken($token)
        ->getJson('/api/v1/notifications', ['Accept-Language' => 'en'])
        ->assertOk()
        ->assertJsonPath('data.0.id', (string) $recipient->id)
        ->assertJsonPath('data.0.read', false);

    $this->withToken($token)
        ->postJson('/api/v1/notifications/read', ['ids' => [(string) $recipient->id]])
        ->assertOk()
        ->assertJsonStructure(['message']);

    expect($recipient->fresh()->read_at)->not->toBeNull();
});
