<?php

declare(strict_types=1);

namespace App\Modules\Shared\Database\Seeders;

use App\Modules\Academy\Models\Branch;
use App\Modules\Access\Models\User;
use App\Modules\Billing\Enums\PaymentMethod;
use App\Modules\Billing\Models\SubscriptionPlan;
use App\Modules\Finance\Enums\CashboxEntryKind;
use App\Modules\Finance\Services\CashboxLedger;
use App\Modules\Inventory\Actions\CreateProduct;
use App\Modules\Inventory\Enums\ProductCategory;
use App\Modules\Inventory\Models\InventoryProduct;
use App\Modules\Players\Enums\KitItem;
use App\Modules\Players\Enums\PlayerStatus;
use App\Modules\Players\Models\Player;
use App\Modules\Pos\Actions\CompleteSale;
use App\Modules\Pos\Actions\HoldInvoice;
use App\Modules\Pos\Actions\OpenShift;
use App\Modules\Pos\Actions\ReturnInvoice;
use App\Modules\Pos\DTOs\Cart;
use App\Modules\Pos\DTOs\CartLine;
use App\Modules\Pos\DTOs\DiscountChoice;
use App\Modules\Pos\Enums\DiscountType;
use App\Modules\Pos\Enums\SaleKind;
use App\Modules\Pos\Models\PosShift;
use App\Modules\PrivateBookings\Models\PrivatePackage;

final class DemoPosAndInventorySeeder
{
    public function seed(Branch $branch, User $owner): void
    {
        if (InventoryProduct::withoutBranchScope()->where('branch_id', $branch->id)->exists()) {
            return;
        }

        $createProduct = app(CreateProduct::class);
        $createProduct->execute('طقم التدريب الرسمي', 'Official Training Kit', ProductCategory::Clothing, '450.00', true, KitItem::Training, 3, true, [8 => 6, 10 => 9, 11 => 4, 12 => 11, 14 => 4], 0, $owner->id);
        $createProduct->execute('طقم المباريات', 'Match Kit', ProductCategory::Clothing, '520.00', true, KitItem::Match, 3, true, [8 => 3, 10 => 5, 11 => 2, 12 => 0, 14 => 1], 0, $owner->id);
        $jacket = $createProduct->execute('جاكيت شتوي', 'Winter Jacket', ProductCategory::Clothing, '650.00', true, KitItem::Jacket, 3, true, [8 => 2, 10 => 3, 11 => 1, 12 => 4, 14 => 2], 0, $owner->id);
        $ball = $createProduct->execute('كرة قدم مقاس 4', 'Football Size 4', ProductCategory::Equipment, '380.00', false, null, 3, true, [], 20, $owner->id);
        $createProduct->execute('واقي ساق', 'Shin Guards', ProductCategory::Equipment, '120.00', false, null, 3, true, [], 3, $owner->id);

        $cashbox = app(CashboxLedger::class);
        foreach ([2, 1] as $daysAgo) {
            $closed = PosShift::withoutBranchScope()->create([
                'branch_id' => $branch->id, 'cashier_id' => $owner->id,
                'opened_at' => now()->subDays($daysAgo)->setTime(10, 0), 'opening_balance' => '1000.00',
                'closed_at' => now()->subDays($daysAgo)->setTime(18, 0), 'closed_by' => $owner->id,
                'expected_cash' => '2450.00', 'counted_cash' => $daysAgo === 2 ? '2450.00' : '2430.00',
                'difference' => $daysAgo === 2 ? '0.00' : '-20.00',
                'close_note' => $daysAgo === 1 ? 'Cash drawer rounding difference' : null,
            ]);
            $cashbox->record(CashboxEntryKind::ShiftClose, (string) $closed->counted_cash, $closed, null, $owner->id, $closed->closed_at, $branch->id);
        }

        app(OpenShift::class)->execute($owner, '1000.00');

        $players = Player::withoutBranchScope()->where('branch_id', $branch->id)->where('status', PlayerStatus::Active)->orderBy('id')->take(12)->get()->values();
        $plan = SubscriptionPlan::query()->where('duration_months', 1)->first();
        $pkg = PrivatePackage::query()->first();
        $complete = app(CompleteSale::class);
        $none = new DiscountChoice(DiscountType::None);

        if ($plan !== null) {
            foreach ($players->take(10) as $idx => $player) {
                $method = $idx % 3 === 0 ? PaymentMethod::Card : PaymentMethod::Cash;
                $inv = $complete->execute($owner, new Cart([new CartLine(SaleKind::SubscriptionPlan, $plan->id)]), $player, null, $none, $method, $method === PaymentMethod::Cash ? '1000.00' : null);
                if ($idx === 9) {
                    app(ReturnInvoice::class)->execute($inv, $owner, 'Parent requested refund');
                }
            }
        }

        if ($players->get(10) !== null) {
            $complete->execute($owner, new Cart([new CartLine(SaleKind::Merchandise, $jacket->id, 10, 1)]), $players->get(10), null, $none, PaymentMethod::Cash, '700.00');
        }
        if ($pkg !== null && $players->get(11) !== null) {
            $complete->execute($owner, new Cart([new CartLine(SaleKind::PrivatePackage, $pkg->id)]), $players->get(11), null, $none, PaymentMethod::Instapay);
        }

        $complete->execute($owner, new Cart([new CartLine(SaleKind::Merchandise, $ball->id, null, 2)]), null, 'Walk-in Parent', $none, PaymentMethod::Cash, '800.00');
        app(HoldInvoice::class)->execute($owner, new Cart([new CartLine(SaleKind::Merchandise, $ball->id, null, 1)]), null, 'Waiting Customer', $none);
    }
}
