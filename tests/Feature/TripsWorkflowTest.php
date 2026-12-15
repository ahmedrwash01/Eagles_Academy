<?php

declare(strict_types=1);

use App\Modules\Academy\Models\Branch;
use App\Modules\Access\Models\User;
use App\Modules\Billing\Enums\PaymentMethod;
use App\Modules\Billing\Enums\PaymentPurpose;
use App\Modules\Billing\Models\Payment;
use App\Modules\Billing\Queries\PlayerLedger;
use App\Modules\Players\Models\Player;
use App\Modules\Pos\Actions\CompleteSale;
use App\Modules\Pos\Actions\OpenShift;
use App\Modules\Pos\Actions\ReturnInvoice;
use App\Modules\Pos\DTOs\Cart;
use App\Modules\Pos\DTOs\CartLine;
use App\Modules\Pos\DTOs\DiscountChoice;
use App\Modules\Pos\Enums\DiscountType;
use App\Modules\Pos\Enums\SaleKind;
use App\Modules\Trips\Actions\CancelTrip;
use App\Modules\Trips\Actions\RegisterPlayerForTrip;
use App\Modules\Trips\Enums\RegistrationSource;
use App\Modules\Trips\Enums\RegistrationStatus;
use App\Modules\Trips\Enums\TripStatus;
use App\Modules\Trips\Events\TripCancelled;
use App\Modules\Trips\Events\TripRegistrationOpened;
use App\Modules\Trips\Exceptions\TripCannotBeCancelled;
use App\Modules\Trips\Exceptions\TripFull;
use App\Modules\Trips\Models\Trip;
use App\Modules\Trips\Pos\TripDueProvider;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;

uses(RefreshDatabase::class);

it('enforces seat safety revives cancelled rows and dispatches scheduled open event once', function (): void {
    Event::fake([TripRegistrationOpened::class]);
    $branch = Branch::factory()->create();
    $trip = Trip::factory()->create([
        'branch_id' => $branch->id,
        'seats_total' => 1,
        'price' => '450.00',
        'registration_opens_at' => now()->subMinute(),
        'notify_on_publish' => true,
        'registration_notified_at' => null,
    ]);
    $p1 = Player::factory()->create(['branch_id' => $branch->id]);
    $p2 = Player::factory()->create(['branch_id' => $branch->id]);

    $action = app(RegisterPlayerForTrip::class);
    $reg1 = $action->handle($trip, $p1, RegistrationSource::Manual);
    expect($action->handle($trip, $p1, RegistrationSource::Manual)->id)->toBe($reg1->id);
    expect(fn () => $action->handle($trip, $p2, RegistrationSource::App))->toThrow(TripFull::class);

    $reg1->update(['status' => RegistrationStatus::Cancelled, 'cancelled_at' => now()]);
    $revived = $action->handle($trip, $p1, RegistrationSource::App);
    expect($revived->id)->toBe($reg1->id);
    expect($revived->status)->toBe(RegistrationStatus::Registered);

    $this->artisan('content:open-trip-registrations')->assertSuccessful();
    $this->artisan('content:open-trip-registrations')->assertSuccessful();
    Event::assertDispatchedTimes(TripRegistrationOpened::class, 1);
});

it('sells and returns a trip through POS updates ledger and guards cancel trip', function (): void {
    Event::fake([TripCancelled::class]);
    $branch = Branch::factory()->create();
    $owner = User::factory()->create(['is_owner' => true, 'is_active' => true, 'branch_id' => $branch->id]);
    $player = Player::factory()->create(['branch_id' => $branch->id]);
    $trip = Trip::factory()->create(['branch_id' => $branch->id, 'price' => '450.00', 'seats_total' => 10]);

    app(RegisterPlayerForTrip::class)->handle($trip, $player, RegistrationSource::App);
    expect(app(TripDueProvider::class)->dues($player))->toHaveCount(1);
    expect(app(PlayerLedger::class)->forPlayer($player)['entries'])->not->toBeEmpty();

    session(['current_branch_id' => $branch->id]);
    app(OpenShift::class)->execute($owner, '0.00');
    $invoice = app(CompleteSale::class)->execute(
        $owner,
        new Cart([new CartLine(SaleKind::Trip, $trip->id)]),
        $player,
        null,
        new DiscountChoice(DiscountType::None),
        PaymentMethod::Cash,
        '450.00',
    );

    expect(Payment::withoutBranchScope()->where('pos_invoice_id', $invoice->id)->where('purpose', PaymentPurpose::Trip)->count())->toBe(1);
    expect(app(TripDueProvider::class)->dues($player))->toBeEmpty();
    expect(fn () => app(CancelTrip::class)->handle($trip, $owner->id))->toThrow(TripCannotBeCancelled::class);

    app(ReturnInvoice::class)->execute($invoice->fresh(), $owner, 'Refund');
    expect(app(TripDueProvider::class)->dues($player))->toHaveCount(1);

    app(CancelTrip::class)->handle($trip->fresh(), $owner->id);
    expect($trip->fresh()->status)->toBe(TripStatus::Cancelled);
    Event::assertDispatched(TripCancelled::class);
});

it('validates trip form enforces access control and exports registrants', function (): void {
    $branch = Branch::factory()->create();
    $owner = User::factory()->create(['is_owner' => true, 'is_active' => true]);
    $trip = Trip::factory()->create(['branch_id' => $branch->id]);

    $this->actingAs($owner)
        ->withSession(['current_branch_id' => $branch->id])
        ->post(route('content.trips.store'), [
            'title_ar' => 'رحلة',
            'title_en' => 'Trip Only',
            'destination' => 'الفيوم',
            'starts_on' => now()->addDays(5)->toDateString(),
            'price' => 300,
            'seats_total' => 20,
            'status' => 'draft',
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect();

    $this->actingAs($owner)
        ->withSession(['current_branch_id' => $branch->id])
        ->post(route('content.trips.store'), [
            'destination' => 'الفيوم',
            'starts_on' => now()->addDays(5)->toDateString(),
            'price' => 300,
            'seats_total' => 20,
            'status' => 'draft',
        ])
        ->assertSessionHasErrors(['title_ar']);

    $this->actingAs($owner)
        ->withSession(['current_branch_id' => $branch->id])
        ->get(route('content.trips.registrants.export', $trip))
        ->assertOk();
});
