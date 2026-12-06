<?php

declare(strict_types=1);

namespace App\Modules\Pos\Http\Controllers;

use App\Modules\Academy\Models\Branch;
use App\Modules\Academy\Services\CurrentBranch;
use App\Modules\Access\Models\User;
use App\Modules\Billing\Models\PaymentAccount;
use App\Modules\Billing\Queries\PlayerBillingStates;
use App\Modules\Billing\Services\SiblingDiscount;
use App\Modules\Players\Models\Player;
use App\Modules\Pos\Models\PosInvoice;
use App\Modules\Pos\Models\PosShift;
use App\Modules\Pos\Queries\CustomerDues;
use App\Modules\Pos\Queries\ShiftTotals;
use App\Modules\Pos\Services\CatalogRegistry;
use App\Modules\Pos\Services\InvoiceNumbers;
use App\Modules\Settings\Enums\SettingKey;
use App\Modules\Settings\Services\SettingsRepository;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

final class PosController
{
    public function __invoke(
        Request $request,
        CurrentBranch $currentBranch,
        CatalogRegistry $catalog,
        InvoiceNumbers $numbers,
        ShiftTotals $shiftTotals,
        CustomerDues $dues,
        PlayerBillingStates $billingStates,
        SiblingDiscount $siblingDiscount,
        SettingsRepository $settings,
    ): View {
        /** @var User $user */
        $user = $request->user();
        $branchId = $currentBranch->id();
        $branch = $branchId !== null ? Branch::query()->find($branchId) : null;
        $shift = PosShift::query()->where('cashier_id', $user->id)->whereNull('closed_at')->first();

        $resume = $request->filled('resume')
            ? PosInvoice::query()->with(['player.guardian', 'lines'])->find($request->integer('resume'))
            : null;

        $playerId = ($resume !== null ? $resume->player_id : null) ?? ($request->filled('player') ? $request->integer('player') : null);
        $player = $playerId !== null ? Player::query()->with('guardian')->find($playerId) : null;

        $preselectedPlayer = null;
        if ($player !== null) {
            $sib = $siblingDiscount->forPlayer($player, '100.00');
            $preselectedPlayer = [
                'id' => $player->id,
                'name' => $player->name,
                'jersey_number' => $player->jersey_number,
                'birth_year' => $player->birth_date->year,
                'guardian_name' => $player->guardian?->name,
                'guardian_phone' => $player->guardian?->phone,
                'status' => $player->status->value,
                'billing' => $billingStates->forPlayers([$player->id])[$player->id] ?? null,
                'sibling_available' => (float) $sib['discount'] > 0,
                'dues' => $dues->forPlayer($player),
            ];
        }

        return view('pos::index', [
            'shift' => $shift,
            'totals' => $shift ? $shiftTotals->forShift($shift) : null,
            'nextNumber' => $branchId !== null ? $numbers->preview($branchId) : 'INV-'.now()->format('ym').'-0001',
            'categories' => $catalog->categories(),
            'catalogItems' => $branch ? $catalog->all($branch) : collect(),
            'kitSizes' => $settings->intList(SettingKey::KitSizes),
            'preselectedPlayer' => $preselectedPlayer,
            'resumedInvoice' => $resume,
            'paymentAccounts' => PaymentAccount::query()->where('is_active', true)->forBranch($branchId)->orderBy('sort_order')->orderBy('id')->get(),
        ]);
    }
}
