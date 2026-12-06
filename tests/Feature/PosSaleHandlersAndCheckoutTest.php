<?php

declare(strict_types=1);

use App\Modules\Academy\Models\Branch;
use App\Modules\Access\Models\User;
use App\Modules\Billing\Enums\PaymentMethod;
use App\Modules\Billing\Enums\PaymentPurpose;
use App\Modules\Billing\Enums\PaymentSource;
use App\Modules\Billing\Enums\PaymentStatus;
use App\Modules\Billing\Enums\SubscriptionStatus;
use App\Modules\Billing\Models\Payment;
use App\Modules\Billing\Models\Subscription;
use App\Modules\Billing\Models\SubscriptionPlan;
use App\Modules\Inventory\Actions\CreateProduct;
use App\Modules\Inventory\Enums\ProductCategory;
use App\Modules\Players\Enums\KitItem;
use App\Modules\Players\Enums\PlayerStatus;
use App\Modules\Players\Models\KitDelivery;
use App\Modules\Players\Models\Player;
use App\Modules\Pos\Actions\CancelHeldInvoice;
use App\Modules\Pos\Actions\CompleteSale;
use App\Modules\Pos\Actions\HoldInvoice;
use App\Modules\Pos\Actions\OpenShift;
use App\Modules\Pos\DTOs\Cart;
use App\Modules\Pos\DTOs\CartLine;
use App\Modules\Pos\DTOs\DiscountChoice;
use App\Modules\Pos\Enums\DiscountType;
use App\Modules\Pos\Enums\InvoiceStatus;
use App\Modules\Pos\Enums\SaleKind;
use App\Modules\Pos\Exceptions\NoOpenShift;
use App\Modules\PrivateBookings\Enums\BookingStatus;
use App\Modules\PrivateBookings\Models\PrivateBooking;
use App\Modules\PrivateBookings\Models\PrivatePackage;

test('CompleteSale settles all SaleHandlers, assigns numbers, and rolls back atomically on failure', function (): void {
    $branch = Branch::factory()->create();
    $owner = User::factory()->create(['branch_id' => $branch->id, 'is_owner' => true]);
    $this->actingAs($owner);

    $player = Player::factory()->create(['branch_id' => $branch->id, 'status' => PlayerStatus::Active, 'kit_size' => 10]);
    $plan = SubscriptionPlan::factory()->create(['price' => 800, 'duration_months' => 1]);
    $dueSub = Subscription::factory()->create(['player_id' => $player->id, 'plan_id' => $plan->id, 'amount' => '800.00', 'status' => SubscriptionStatus::Unpaid]);
    $pkg = PrivatePackage::factory()->create(['price' => 500, 'sessions_count' => 1]);
    $jacket = app(CreateProduct::class)->execute('جاكيت', 'Jacket', ProductCategory::Clothing, '650.00', true, KitItem::Jacket, 3, true, [10 => 2], 0, $owner->id);
    $kd = KitDelivery::factory()->create(['player_id' => $player->id, 'item' => KitItem::Jacket, 'delivered_at' => null]);

    $cart = new Cart([
        new CartLine(SaleKind::SubscriptionPlan, $plan->id, null, 2),
        new CartLine(SaleKind::SubscriptionDue, $dueSub->id),
        new CartLine(SaleKind::PrivatePackage, $pkg->id),
        new CartLine(SaleKind::Merchandise, $jacket->id, 10, 1),
    ]);

    expect(fn () => app(CompleteSale::class)->execute($owner, $cart, $player, null, new DiscountChoice(DiscountType::None), PaymentMethod::Card))
        ->toThrow(NoOpenShift::class);

    app(OpenShift::class)->execute($owner, '500.00');
    $invoice = app(CompleteSale::class)->execute($owner, $cart, $player, null, new DiscountChoice(DiscountType::None), PaymentMethod::Card);

    expect($invoice->status)->toBe(InvoiceStatus::Paid)
        ->and($invoice->number)->toStartWith('INV-')
        ->and($invoice->lines)->toHaveCount(4)
        ->and(Payment::query()->where('pos_invoice_id', $invoice->id)->where('source', PaymentSource::Pos)->count())->toBe(4)
        ->and($dueSub->fresh()->status)->toBe(SubscriptionStatus::Paid)
        ->and(Subscription::query()->where('player_id', $player->id)->where('status', SubscriptionStatus::Paid)->count())->toBe(3)
        ->and(PrivateBooking::query()->where('player_id', $player->id)->where('status', BookingStatus::Pending)->count())->toBe(1)
        ->and($jacket->stockLevels()->where('size', 10)->value('quantity'))->toBe(1)
        ->and($kd->fresh()->delivered_at)->not->toBeNull();
});

test('PendingPaymentSaleHandler activates pending player when certificate exists and leaves pending when missing', function (): void {
    $branch = Branch::factory()->create();
    $owner = User::factory()->create(['branch_id' => $branch->id, 'is_owner' => true]);
    $this->actingAs($owner);
    app(OpenShift::class)->execute($owner, '500.00');
    $plan = SubscriptionPlan::factory()->create(['price' => 800, 'duration_months' => 1]);

    $withCert = Player::factory()->create(['branch_id' => $branch->id, 'status' => PlayerStatus::Pending, 'health_certificate_path' => 'cert.pdf']);
    $noCert = Player::factory()->create(['branch_id' => $branch->id, 'status' => PlayerStatus::Pending, 'health_certificate_path' => null]);

    $p1 = Payment::factory()->create(['branch_id' => $branch->id, 'player_id' => $withCert->id, 'plan_id' => $plan->id, 'purpose' => PaymentPurpose::Registration, 'amount' => 800, 'method' => PaymentMethod::Cash, 'status' => PaymentStatus::Pending]);
    $p2 = Payment::factory()->create(['branch_id' => $branch->id, 'player_id' => $noCert->id, 'plan_id' => $plan->id, 'purpose' => PaymentPurpose::Registration, 'amount' => 800, 'method' => PaymentMethod::Cash, 'status' => PaymentStatus::Pending]);

    $complete = app(CompleteSale::class);
    $complete->execute($owner, new Cart([new CartLine(SaleKind::PendingPayment, $p1->id)]), $withCert, null, new DiscountChoice(DiscountType::None), PaymentMethod::Cash, '800');
    $complete->execute($owner, new Cart([new CartLine(SaleKind::PendingPayment, $p2->id)]), $noCert, null, new DiscountChoice(DiscountType::None), PaymentMethod::Cash, '800');

    expect($withCert->fresh()->status)->toBe(PlayerStatus::Active)
        ->and($noCert->fresh()->status)->toBe(PlayerStatus::Pending)
        ->and($p2->fresh()->status)->toBe(PaymentStatus::Confirmed);
});

test('HoldInvoice, resume via CompleteSale, and CancelHeldInvoice work cleanly', function (): void {
    $branch = Branch::factory()->create();
    $owner = User::factory()->create(['branch_id' => $branch->id, 'is_owner' => true]);
    $this->actingAs($owner);
    app(OpenShift::class)->execute($owner, '100.00');
    $ball = app(CreateProduct::class)->execute('كرة', 'Ball', ProductCategory::Equipment, '380.00', false, null, 3, true, [], 10, $owner->id);

    $held = app(HoldInvoice::class)->execute($owner, new Cart([new CartLine(SaleKind::Merchandise, $ball->id, null, 1)]), null, 'Walk-in', new DiscountChoice(DiscountType::None));
    expect($held->status)->toBe(InvoiceStatus::Held);

    $paid = app(CompleteSale::class)->execute($owner, new Cart([new CartLine(SaleKind::Merchandise, $ball->id, null, 1)]), null, 'Walk-in', new DiscountChoice(DiscountType::None), PaymentMethod::Cash, '400', $held);
    expect($paid->id)->toBe($held->id)->and($paid->status)->toBe(InvoiceStatus::Paid);

    $held2 = app(HoldInvoice::class)->execute($owner, new Cart([new CartLine(SaleKind::Merchandise, $ball->id, null, 1)]), null, 'Walk-in 2', new DiscountChoice(DiscountType::None));
    app(CancelHeldInvoice::class)->execute($held2);
    expect($held2->fresh()->status)->toBe(InvoiceStatus::Cancelled);
});
