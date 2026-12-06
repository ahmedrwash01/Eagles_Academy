<?php

declare(strict_types=1);

use App\Modules\Academy\Models\Branch;
use App\Modules\Access\Models\User;
use App\Modules\Billing\Enums\PaymentMethod;
use App\Modules\Billing\Models\SubscriptionPlan;
use App\Modules\Inventory\Actions\CreateProduct;
use App\Modules\Inventory\Enums\ProductCategory;
use App\Modules\Inventory\Services\StockAlerts;
use App\Modules\Players\Enums\PlayerStatus;
use App\Modules\Players\Models\Guardian;
use App\Modules\Players\Models\Player;
use App\Modules\Pos\DTOs\Cart;
use App\Modules\Pos\DTOs\CartLine;
use App\Modules\Pos\DTOs\DiscountChoice;
use App\Modules\Pos\Enums\DiscountType;
use App\Modules\Pos\Enums\SaleKind;
use App\Modules\Pos\Services\DiscountAllocator;
use App\Modules\Pos\Services\InvoiceNumbers;
use App\Modules\Pos\Services\PosPricing;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

test('DiscountAllocator splits pro rata in cents and assigns remainder to last line', function (): void {
    $shares = app(DiscountAllocator::class)->split(['100.00', '100.00', '100.00'], '10.00');
    expect($shares)->toBe(['3.33', '3.33', '3.34']);
});

test('InvoiceNumbers increments per branch and resets per YYMM month without duplicates', function (): void {
    $b1 = Branch::factory()->create();
    $b2 = Branch::factory()->create();
    $nums = app(InvoiceNumbers::class);

    Carbon::setTestNow('2026-11-15 10:00:00');
    expect($nums->preview($b1->id))->toBe('INV-2611-0001')
        ->and($nums->next($b1->id))->toBe('INV-2611-0001')
        ->and($nums->next($b1->id))->toBe('INV-2611-0002')
        ->and($nums->next($b2->id))->toBe('INV-2611-0001');

    Carbon::setTestNow('2026-12-01 09:00:00');
    expect($nums->next($b1->id))->toBe('INV-2612-0001');
    Carbon::setTestNow();
});

test('StockAlerts detects sold-out sizes, low sizes, and low flat products', function (): void {
    $branch = Branch::factory()->create();
    $this->actingAs(User::factory()->create(['branch_id' => $branch->id, 'is_owner' => true]));

    $sized = app(CreateProduct::class)->execute('كيت', 'Kit', ProductCategory::Clothing, '500.00', true, null, 3, true, [10 => 0, 12 => 2, 14 => 8]);
    $flat = app(CreateProduct::class)->execute('واقي', 'Shin', ProductCategory::Equipment, '120.00', false, null, 3, true, [], 3);

    $alerts = app(StockAlerts::class);
    expect($alerts->forProduct($sized))->toHaveCount(2)
        ->and($alerts->forProduct($flat))->toHaveCount(1);
});

test('PosPricing enforces customer, walk-in, sibling, manual reason, and cash change rules', function (): void {
    $branch = Branch::factory()->create();
    $this->actingAs(User::factory()->create(['branch_id' => $branch->id, 'is_owner' => true]));
    $guardian = Guardian::factory()->create();
    $oldest = Player::factory()->create(['branch_id' => $branch->id, 'guardian_id' => $guardian->id, 'status' => PlayerStatus::Active, 'activated_at' => now()->subMonth()]);
    $sib = Player::factory()->create(['branch_id' => $branch->id, 'guardian_id' => $guardian->id, 'status' => PlayerStatus::Active, 'activated_at' => now()]);
    $plan = SubscriptionPlan::factory()->create(['price' => 800, 'duration_months' => 1]);
    $ball = app(CreateProduct::class)->execute('كرة', 'Ball', ProductCategory::Equipment, '380.00', false, null, 3, true, [], 5);

    $pricing = app(PosPricing::class);
    $walkInPlan = $pricing->quote(new Cart([new CartLine(SaleKind::SubscriptionPlan, $plan->id)]), null, new DiscountChoice(DiscountType::None));
    expect($walkInPlan->isValid())->toBeFalse();

    $walkInBall = $pricing->quote(new Cart([new CartLine(SaleKind::Merchandise, $ball->id, null, 1)]), null, new DiscountChoice(DiscountType::Manual, '20', ''), PaymentMethod::Cash, '400');
    expect($walkInBall->isValid())->toBeFalse();

    $sibQuote = $pricing->quote(new Cart([new CartLine(SaleKind::SubscriptionPlan, $plan->id)]), $sib, new DiscountChoice(DiscountType::Sibling), PaymentMethod::Cash, '800');
    expect($sibQuote->isValid())->toBeTrue()
        ->and($sibQuote->total)->toBe('720.00')
        ->and($sibQuote->changeGiven)->toBe('80.00');
    expect($oldest->id)->toBeInt();
});
