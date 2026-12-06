<?php

declare(strict_types=1);

use App\Modules\Academy\Models\Branch;
use App\Modules\Access\Enums\PageKey;
use App\Modules\Access\Models\User;
use App\Modules\Access\Models\UserPageAccess;
use App\Modules\Billing\Enums\PaymentMethod;
use App\Modules\Billing\Enums\PaymentStatus;
use App\Modules\Billing\Enums\SubscriptionStatus;
use App\Modules\Billing\Models\Payment;
use App\Modules\Billing\Models\Subscription;
use App\Modules\Billing\Models\SubscriptionPlan;
use App\Modules\Finance\Enums\CashboxEntryKind;
use App\Modules\Finance\Models\CashboxEntry;
use App\Modules\Inventory\Actions\CreateProduct;
use App\Modules\Inventory\Enums\ProductCategory;
use App\Modules\Players\Enums\KitItem;
use App\Modules\Players\Enums\PlayerStatus;
use App\Modules\Players\Models\KitDelivery;
use App\Modules\Players\Models\Player;
use App\Modules\Pos\Actions\CloseShift;
use App\Modules\Pos\Actions\CompleteSale;
use App\Modules\Pos\Actions\HoldInvoice;
use App\Modules\Pos\Actions\OpenShift;
use App\Modules\Pos\Actions\ReturnInvoice;
use App\Modules\Pos\DTOs\Cart;
use App\Modules\Pos\DTOs\CartLine;
use App\Modules\Pos\DTOs\DiscountChoice;
use App\Modules\Pos\Enums\DiscountType;
use App\Modules\Pos\Enums\InvoiceStatus;
use App\Modules\Pos\Enums\SaleKind;
use App\Modules\Pos\Events\PosShiftClosed;
use App\Modules\Pos\Exceptions\ReturnNotAllowed;
use App\Modules\Pos\Exceptions\SaleNotAllowed;
use App\Modules\Pos\Queries\ShiftTotals;
use Illuminate\Support\Facades\Event;

test('OpenShift, ShiftTotals, and CloseShift enforce rules and write cashbox entries', function (): void {
    Event::fake([PosShiftClosed::class]);
    $branch = Branch::factory()->create();
    $cashier = User::factory()->create(['branch_id' => $branch->id, 'is_owner' => false]);
    $this->actingAs($cashier);

    $shift = app(OpenShift::class)->execute($cashier, '1000.00');
    expect(fn () => app(OpenShift::class)->execute($cashier, '500.00'))->toThrow(SaleNotAllowed::class);
    expect(CashboxEntry::query()->where('kind', CashboxEntryKind::ShiftOpen)->value('amount'))->toBe('-1000.00');

    $ball = app(CreateProduct::class)->execute('كرة', 'Ball', ProductCategory::Equipment, '380.00', false, null, 3, true, [], 10, $cashier->id);
    app(CompleteSale::class)->execute($cashier, new Cart([new CartLine(SaleKind::Merchandise, $ball->id, null, 1)]), null, 'Walk-in', new DiscountChoice(DiscountType::None), PaymentMethod::Cash, '400');

    $held = app(HoldInvoice::class)->execute($cashier, new Cart([new CartLine(SaleKind::Merchandise, $ball->id, null, 1)]), null, 'Held', new DiscountChoice(DiscountType::None));
    expect(fn () => app(CloseShift::class)->execute($shift, $cashier, '1380.00'))->toThrow(SaleNotAllowed::class);
    $held->update(['status' => InvoiceStatus::Cancelled]);

    $totals = app(ShiftTotals::class)->forShift($shift);
    expect($totals['expectedCash'])->toBe('1380.00');

    expect(fn () => app(CloseShift::class)->execute($shift, $cashier, '1370.00', ''))->toThrow(SaleNotAllowed::class);
    $closed = app(CloseShift::class)->execute($shift, $cashier, '1370.00', 'Short 10 EGP');

    expect($closed->difference)->toBe('-10.00')
        ->and(CashboxEntry::query()->where('kind', CashboxEntryKind::ShiftClose)->value('amount'))->toBe('1370.00');
    Event::assertDispatched(PosShiftClosed::class);

    expect(fn () => app(CloseShift::class)->execute($closed, $cashier, '1370.00', 'Again'))->toThrow(SaleNotAllowed::class);
});

test('ReturnInvoice requires owner approval for cashiers, reverses side effects, and updates cash expected', function (): void {
    $branch = Branch::factory()->create();
    $owner = User::factory()->create(['branch_id' => $branch->id, 'username' => 'owner1', 'password' => 'secret123', 'is_owner' => true]);
    $cashier = User::factory()->create(['branch_id' => $branch->id, 'is_owner' => false]);
    UserPageAccess::query()->create(['user_id' => $cashier->id, 'page' => PageKey::Pos]);

    $this->actingAs($cashier);
    $shift = app(OpenShift::class)->execute($cashier, '1000.00');
    $player = Player::factory()->create(['branch_id' => $branch->id, 'status' => PlayerStatus::Active, 'kit_size' => 10]);
    $plan = SubscriptionPlan::factory()->create(['price' => 800, 'duration_months' => 1]);
    $jacket = app(CreateProduct::class)->execute('جاكيت', 'Jacket', ProductCategory::Clothing, '650.00', true, KitItem::Jacket, 3, true, [10 => 2], 0, $owner->id);
    $kd = KitDelivery::factory()->create(['player_id' => $player->id, 'item' => KitItem::Jacket, 'delivered_at' => null]);

    $inv = app(CompleteSale::class)->execute(
        $cashier,
        new Cart([new CartLine(SaleKind::SubscriptionPlan, $plan->id), new CartLine(SaleKind::Merchandise, $jacket->id, 10, 1)]),
        $player,
        null,
        new DiscountChoice(DiscountType::None),
        PaymentMethod::Cash,
        '1500.00',
    );

    expect(fn () => app(ReturnInvoice::class)->execute($inv, $cashier, 'Wrong item', 'owner1', 'badpass'))
        ->toThrow(ReturnNotAllowed::class);

    $returned = app(ReturnInvoice::class)->execute($inv, $cashier, 'Wrong item', 'owner1', 'secret123');
    expect($returned->status)->toBe(InvoiceStatus::Returned)
        ->and($returned->return_approved_by)->toBe($owner->id)
        ->and($returned->return_shift_id)->toBe($shift->id)
        ->and(Payment::query()->where('pos_invoice_id', $inv->id)->where('status', PaymentStatus::Refunded)->count())->toBe(2)
        ->and(Subscription::query()->where('player_id', $player->id)->where('status', SubscriptionStatus::Cancelled)->count())->toBe(1)
        ->and($jacket->stockLevels()->where('size', 10)->value('quantity'))->toBe(2)
        ->and($kd->fresh()->delivered_at)->toBeNull()
        ->and(app(ShiftTotals::class)->forShift($shift)['expectedCash'])->toBe('1000.00');

    $pendingPay = Payment::factory()->create(['branch_id' => $branch->id, 'player_id' => $player->id, 'plan_id' => $plan->id, 'method' => PaymentMethod::Cash, 'status' => PaymentStatus::Pending]);
    $pendingInv = app(CompleteSale::class)->execute($cashier, new Cart([new CartLine(SaleKind::PendingPayment, $pendingPay->id)]), $player, null, new DiscountChoice(DiscountType::None), PaymentMethod::Cash, '1000');
    expect(fn () => app(ReturnInvoice::class)->execute($pendingInv, $cashier, 'Try return', 'owner1', 'secret123'))->toThrow(ReturnNotAllowed::class);
});
