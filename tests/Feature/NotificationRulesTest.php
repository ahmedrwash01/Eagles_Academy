<?php

declare(strict_types=1);

use App\Modules\Academy\Models\Branch;
use App\Modules\Academy\Models\Team;
use App\Modules\Access\Models\User;
use App\Modules\Attendance\Enums\AttendanceStatus;
use App\Modules\Attendance\Events\PlayerMarkedAbsent;
use App\Modules\Billing\Actions\ConfirmPayment;
use App\Modules\Billing\Actions\RecordPayment;
use App\Modules\Billing\Enums\PaymentMethod;
use App\Modules\Billing\Enums\PaymentPurpose;
use App\Modules\Billing\Enums\PaymentSource;
use App\Modules\Billing\Enums\SubscriptionStatus;
use App\Modules\Billing\Events\SubscriptionDueSoon;
use App\Modules\Billing\Events\SubscriptionReminderRequested;
use App\Modules\Billing\Models\Subscription;
use App\Modules\Complaints\Events\ComplaintReplied;
use App\Modules\Complaints\Models\Complaint;
use App\Modules\Content\Events\NewsPublished;
use App\Modules\Content\Models\NewsPost;
use App\Modules\Forum\Events\ForumEventPublished;
use App\Modules\Forum\Models\ForumEvent;
use App\Modules\Lineup\Events\LineupPublished;
use App\Modules\Lineup\Models\FixtureLineupPlayer;
use App\Modules\Notifications\Models\AppNotification;
use App\Modules\Notifications\Models\AutomaticNotificationSetting;
use App\Modules\Players\Events\PlayerActivated;
use App\Modules\Players\Models\Guardian;
use App\Modules\Players\Models\Player;
use App\Modules\Pos\Actions\OpenShift;
use App\Modules\Pos\Events\PosInvoicePaid;
use App\Modules\Pos\Models\PosInvoice;
use App\Modules\Ratings\Actions\PublishRating;
use App\Modules\Ratings\Events\RatingPublished;
use App\Modules\Ratings\Models\Rating;
use App\Modules\Training\Models\Fixture;
use App\Modules\Training\Models\TrainingSession;
use App\Modules\Trips\Events\TripRegistrationOpened;
use App\Modules\Trips\Models\Trip;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;

uses(RefreshDatabase::class);

it('fires primary and operational rules with dedupe toggle bypass and no double pos receipt', function (): void {
    $branch = Branch::factory()->create();
    $owner = User::factory()->create(['is_owner' => true, 'is_active' => true, 'branch_id' => $branch->id]);
    $guardian = Guardian::factory()->create();
    $team = Team::factory()->create(['branch_id' => $branch->id]);
    $player = Player::factory()->create(['branch_id' => $branch->id, 'guardian_id' => $guardian->id, 'team_id' => $team->id]);

    $sub = Subscription::factory()->create(['player_id' => $player->id, 'status' => SubscriptionStatus::Unpaid, 'due_on' => today()->subDays(10)]);
    event(new SubscriptionDueSoon($sub->id, $player->id, 'before_due'));
    event(new SubscriptionDueSoon($sub->id, $player->id, 'before_due'));
    expect(AppNotification::withoutBranchScope()->where('rule_key', 'subscription_due')->count())->toBe(1);

    AutomaticNotificationSetting::query()->create(['key' => 'payment_late', 'is_enabled' => false]);
    event(new SubscriptionReminderRequested($sub));
    expect(AppNotification::withoutBranchScope()->where('rule_key', 'payment_late')->count())->toBe(1);

    event(new PlayerActivated($player));
    event(new PlayerMarkedAbsent($player->id, 'session', 1, AttendanceStatus::Absent));

    $fixture = Fixture::factory()->create(['branch_id' => $branch->id, 'team_id' => $team->id, 'kickoff_at' => now()->addHours(5)]);
    FixtureLineupPlayer::query()->create(['fixture_id' => $fixture->id, 'player_id' => $player->id, 'slot_index' => 0, 'bench_order' => null]);
    event(new LineupPublished($fixture->id));

    $trip = Trip::factory()->create(['branch_id' => $branch->id]);
    event(new TripRegistrationOpened($trip->id, 40, '450.00'));

    $complaint = Complaint::factory()->create(['branch_id' => $branch->id, 'guardian_id' => $guardian->id]);
    event(new ComplaintReplied($complaint->id, $complaint->reference, $guardian->id, 1));

    $post = NewsPost::factory()->create(['notify_on_publish' => true]);
    event(new NewsPublished($post->id, 'academy'));

    $forum = ForumEvent::factory()->create(['branch_id' => $branch->id]);
    event(new ForumEventPublished($forum->id));

    session(['current_branch_id' => $branch->id]);
    $shift = app(OpenShift::class)->execute($owner, '0.00');
    $invoice = PosInvoice::query()->create(['branch_id' => $branch->id, 'shift_id' => $shift->id, 'created_by' => $owner->id, 'customer_type' => 'player', 'player_id' => $player->id, 'number' => 'INV-1', 'subtotal' => '100.00', 'discount_amount' => '0.00', 'total' => '100.00', 'payment_method' => PaymentMethod::Cash, 'status' => 'paid', 'paid_at' => now()]);
    $payment = app(RecordPayment::class)->execute(PaymentPurpose::Merchandise, '100.00', PaymentMethod::Cash, PaymentSource::Pos, $player);
    $payment->update(['pos_invoice_id' => $invoice->id]);
    app(ConfirmPayment::class)->execute($payment, $owner->id);
    event(new PosInvoicePaid($invoice->id, $branch->id, $shift->id, '100.00'));
    expect(AppNotification::withoutBranchScope()->where('rule_key', 'receipt')->count())->toBe(1);

    TrainingSession::factory()->create(['branch_id' => $branch->id, 'team_id' => $team->id, 'starts_at' => now()->addMinutes(30)]);
    $this->artisan('notifications:training-reminders')->assertSuccessful();
    $this->artisan('notifications:training-reminders')->assertSuccessful();
    expect(AppNotification::withoutBranchScope()->where('rule_key', 'training_reminder')->count())->toBe(1);

    Event::fake([RatingPublished::class]);
    $rating = Rating::factory()->create(['branch_id' => $branch->id, 'player_id' => $player->id, 'published_at' => null]);
    app(PublishRating::class)->execute($rating);
    Event::assertDispatched(RatingPublished::class);
});
