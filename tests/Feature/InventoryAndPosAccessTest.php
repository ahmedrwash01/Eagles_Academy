<?php

declare(strict_types=1);

use App\Modules\Academy\Models\Branch;
use App\Modules\Access\Enums\PageKey;
use App\Modules\Access\Models\User;
use App\Modules\Access\Models\UserPageAccess;
use App\Modules\Billing\Actions\ConfirmPayment;
use App\Modules\Billing\Actions\RecordPayment;
use App\Modules\Billing\Enums\PaymentMethod;
use App\Modules\Billing\Enums\PaymentPurpose;
use App\Modules\Billing\Enums\PaymentSource;
use App\Modules\Finance\Enums\CashboxEntryKind;
use App\Modules\Finance\Models\CashboxEntry;
use App\Modules\Inventory\Actions\CreateProduct;
use App\Modules\Inventory\Enums\ProductCategory;
use App\Modules\Inventory\Exceptions\InsufficientStock;
use App\Modules\Inventory\Services\InventoryService;
use App\Modules\Players\Actions\MarkKitDelivered;
use App\Modules\Players\Enums\KitItem;
use App\Modules\Players\Enums\PlayerStatus;
use App\Modules\Players\Models\KitDelivery;
use App\Modules\Players\Models\Player;
use App\Modules\Pos\Actions\OpenShift;

test('MarkKitDelivered updates stock, refuses sold out or unset size, and restocks on undo', function (): void {
    $branch = Branch::factory()->create();
    $owner = User::factory()->create(['branch_id' => $branch->id, 'is_owner' => true]);
    $this->actingAs($owner);

    $kit = app(CreateProduct::class)->execute('طقم', 'Kit', ProductCategory::Clothing, '450.00', true, KitItem::Training, 3, true, [10 => 1, 12 => 0], 0, $owner->id);
    $pNoSize = Player::factory()->create(['branch_id' => $branch->id, 'kit_size' => null]);
    $pOut = Player::factory()->create(['branch_id' => $branch->id, 'kit_size' => 12]);
    $pOk = Player::factory()->create(['branch_id' => $branch->id, 'kit_size' => 10]);

    $kdNoSize = KitDelivery::factory()->create(['player_id' => $pNoSize->id, 'item' => KitItem::Training, 'delivered_at' => null]);
    $kdOut = KitDelivery::factory()->create(['player_id' => $pOut->id, 'item' => KitItem::Training, 'delivered_at' => null]);
    $kdOk = KitDelivery::factory()->create(['player_id' => $pOk->id, 'item' => KitItem::Training, 'delivered_at' => null]);

    $mark = app(MarkKitDelivered::class);
    expect(fn () => $mark->execute($kdNoSize, true, $owner->id))->toThrow(InsufficientStock::class);
    expect(fn () => $mark->execute($kdOut, true, $owner->id))->toThrow(InsufficientStock::class);

    $mark->execute($kdOk, true, $owner->id);
    expect($kit->stockLevels()->where('size', 10)->value('quantity'))->toBe(0);

    $mark->execute($kdOk->fresh(), false, $owner->id);
    expect($kit->stockLevels()->where('size', 10)->value('quantity'))->toBe(1);
    expect(app(InventoryService::class))->toBeInstanceOf(InventoryService::class);
});

test('Cashbox listener records non-POS cash payments only and ignores POS payments', function (): void {
    $branch = Branch::factory()->create();
    $owner = User::factory()->create(['branch_id' => $branch->id, 'is_owner' => true]);
    $this->actingAs($owner);
    $player = Player::factory()->create(['branch_id' => $branch->id, 'status' => PlayerStatus::Active]);

    $manualCash = app(RecordPayment::class)->execute(PaymentPurpose::Subscription, '800.00', PaymentMethod::Cash, PaymentSource::Manual, $player);
    app(ConfirmPayment::class)->execute($manualCash, $owner->id);

    $posCash = app(RecordPayment::class)->execute(PaymentPurpose::Subscription, '800.00', PaymentMethod::Cash, PaymentSource::Pos, $player);
    app(ConfirmPayment::class)->execute($posCash, $owner->id);

    expect(CashboxEntry::query()->where('kind', CashboxEntryKind::CashPayment)->count())->toBe(1);
});

test('POS endpoints enforce access control, branch isolation, search, and links on Subscriptions and Profile', function (): void {
    $b1 = Branch::factory()->create();
    $b2 = Branch::factory()->create();
    $owner1 = User::factory()->create(['branch_id' => $b1->id, 'is_owner' => true]);
    $noPos = User::factory()->create(['branch_id' => $b1->id, 'is_owner' => false]);
    UserPageAccess::query()->create(['user_id' => $noPos->id, 'page' => PageKey::Subscriptions]);

    $p1 = Player::factory()->create(['branch_id' => $b1->id, 'name' => 'Ziad Branch One', 'status' => PlayerStatus::Active]);
    $p2 = Player::factory()->create(['branch_id' => $b2->id, 'name' => 'Omar Branch Two', 'status' => PlayerStatus::Active]);

    $this->actingAs($noPos)->get(route('pos.index'))->assertForbidden();
    $this->actingAs($noPos)->get(route('subscriptions.index'))->assertOk()->assertDontSee(route('pos.index'));

    $this->actingAs($owner1)->get(route('subscriptions.index'))->assertOk()->assertSee(route('pos.index'));
    $this->actingAs($owner1)->get(route('players.show', $p1))->assertOk()->assertSee(route('pos.index', ['player' => $p1->id]));

    app(OpenShift::class)->execute($owner1, '500.00');
    $this->actingAs($owner1)->get(route('pos.index'))->assertOk();
    $this->actingAs($owner1)->get(route('pos.shift.show'))->assertOk();

    $this->actingAs($owner1)->getJson(route('pos.customers.search', ['q' => 'Branch']))
        ->assertOk()
        ->assertSee('Ziad Branch One')
        ->assertDontSee('Omar Branch Two');
    expect($p2->id)->toBeInt();
});
