<?php

declare(strict_types=1);

use App\Modules\Academy\Models\Branch;
use App\Modules\Access\Enums\PageKey;
use App\Modules\Access\Models\User;
use App\Modules\Access\Models\UserPageAccess;
use App\Modules\Coaches\Models\Coach;
use App\Modules\Players\Models\Player;
use App\Modules\PrivateBookings\Enums\BookingStatus;
use App\Modules\PrivateBookings\Enums\PrivateLocation;
use App\Modules\PrivateBookings\Models\PrivateBooking;
use App\Modules\PrivateBookings\Models\PrivatePackage;
use App\Modules\PrivateBookings\Providers\ActivePackageBadge;
use App\Modules\PrivateBookings\Providers\PrivateBookingsBadgeProvider;
use App\Modules\PrivateBookings\Queries\ActivePackages;
use App\Modules\PrivateBookings\Queries\BookingsList;
use App\Modules\PrivateBookings\Queries\CoachAvailability;
use App\Modules\Training\Enums\SessionType;
use App\Modules\Training\Models\TrainingSession;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

test('sidebar badge, player profile badge, and active packages query work together', function (): void {
    $branch = Branch::factory()->create();
    $owner = User::factory()->create(['branch_id' => $branch->id, 'is_owner' => true]);
    $this->actingAs($owner);
    $coach = Coach::factory()->create(['branch_id' => $branch->id]);
    $player = Player::factory()->create(['branch_id' => $branch->id]);
    $pkg = PrivatePackage::factory()->create(['location' => PrivateLocation::Outside, 'sessions_count' => 4]);

    PrivateBooking::factory()->create([
        'branch_id' => $branch->id, 'player_id' => $player->id, 'package_id' => $pkg->id,
        'status' => BookingStatus::Pending, 'location' => PrivateLocation::Outside,
    ]);
    $active = PrivateBooking::factory()->create([
        'branch_id' => $branch->id, 'player_id' => $player->id, 'package_id' => $pkg->id,
        'status' => BookingStatus::Confirmed, 'coach_id' => $coach->id,
        'location' => PrivateLocation::Outside, 'sessions_total' => 4, 'confirmed_at' => now(),
    ]);
    TrainingSession::factory()->create([
        'branch_id' => $branch->id, 'type' => SessionType::Private, 'coach_id' => $coach->id,
        'pitch_id' => null, 'player_id' => $player->id, 'private_booking_id' => $active->id,
        'starts_at' => now()->addDay(), 'ends_at' => now()->addDay()->addHour(),
    ]);

    expect(app(PrivateBookingsBadgeProvider::class)->counts($owner)[PageKey::PrivateBookings->value])->toBe(1)
        ->and(app(ActivePackageBadge::class)->resolve($player)['label'] ?? null)->not->toBeNull()
        ->and(app(ActivePackages::class)->fetch())->toHaveCount(1);

    $this->get(route('players.show', $player))->assertOk()->assertSee($player->name);
});

test('branch isolation, page access control, and constant query count on bookings list', function (): void {
    $b1 = Branch::factory()->create();
    $b2 = Branch::factory()->create();
    $owner1 = User::factory()->create(['branch_id' => $b1->id, 'is_owner' => true]);
    $staffNoAccess = User::factory()->create(['branch_id' => $b1->id, 'is_owner' => false]);
    UserPageAccess::query()->create(['user_id' => $staffNoAccess->id, 'page' => PageKey::Home]);
    $p1 = Player::factory()->create(['branch_id' => $b1->id]);
    $p2 = Player::factory()->create(['branch_id' => $b2->id]);
    $pkg = PrivatePackage::factory()->create();

    foreach (range(1, 5) as $_) {
        PrivateBooking::factory()->create(['branch_id' => $b1->id, 'player_id' => $p1->id, 'package_id' => $pkg->id]);
    }
    PrivateBooking::factory()->create(['branch_id' => $b2->id, 'player_id' => $p2->id, 'package_id' => $pkg->id]);

    $this->actingAs($staffNoAccess)->get(route('private-bookings.index'))->assertForbidden();

    $this->actingAs($owner1)->get(route('private-bookings.index'))
        ->assertOk()
        ->assertSee($p1->name)
        ->assertDontSee($p2->name);

    DB::enableQueryLog();
    DB::flushQueryLog();
    $result = app(BookingsList::class)->fetch();
    $queries = count(DB::getQueryLog());
    DB::disableQueryLog();

    expect($result['counts']['all'])->toBe(5)->and($queries)->toBeLessThanOrEqual(12);
    expect(app(CoachAvailability::class)->forBooking($result['bookings']->first(), []))->toBeInstanceOf(Collection::class);
});
