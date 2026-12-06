<?php

declare(strict_types=1);

namespace App\Modules\Pos\Http\Controllers;

use App\Modules\Access\Models\User;
use App\Modules\Inventory\Queries\InventoryOverview;
use App\Modules\Pos\Actions\CloseShift;
use App\Modules\Pos\Actions\OpenShift;
use App\Modules\Pos\Exceptions\SaleNotAllowed;
use App\Modules\Pos\Http\Requests\CloseShiftRequest;
use App\Modules\Pos\Http\Requests\OpenShiftRequest;
use App\Modules\Pos\Models\PosInvoice;
use App\Modules\Pos\Models\PosShift;
use App\Modules\Pos\Queries\InvoicesList;
use App\Modules\Pos\Queries\ShiftTotals;
use App\Modules\Settings\Enums\SettingKey;
use App\Modules\Settings\Services\SettingsRepository;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

final class ShiftController
{
    public function open(OpenShiftRequest $request, OpenShift $openShift): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        try {
            $openShift->execute($user, (string) $request->validated('opening_balance'));
        } catch (SaleNotAllowed $e) {
            return back()->withErrors(['opening_balance' => $e->getMessage()]);
        }

        return to_route('pos.index')->with('status', __('pos::messages.flash.shift_opened'));
    }

    public function show(
        Request $request,
        ShiftTotals $shiftTotals,
        InvoicesList $invoicesList,
        InventoryOverview $inventory,
        SettingsRepository $settings,
    ): View {
        /** @var User $user */
        $user = $request->user();
        $shiftId = $request->integer('shift');
        $shift = $shiftId > 0
            ? PosShift::query()->with('cashier:id,name')->findOrFail($shiftId)
            : PosShift::query()->with('cashier:id,name')->where('cashier_id', $user->id)->latest('opened_at')->first();

        $tab = $request->string('tab')->toString() ?: 'all';
        $list = $shift ? $invoicesList->forShift($shift, $tab, 15) : ['invoices' => collect(), 'counts' => ['all' => 0, 'returned' => 0, 'held' => 0]];
        $selectedInvoice = $request->filled('invoice')
            ? PosInvoice::query()->with(['player', 'lines'])->find($request->integer('invoice'))
            : ($shift ? PosInvoice::query()->with(['player', 'lines'])->where('shift_id', $shift->id)->latest('id')->first() : null);

        $history = PosShift::query()
            ->with('cashier:id,name')
            ->when(! $user->is_owner, static fn ($q) => $q->where('cashier_id', $user->id))
            ->orderByDesc('opened_at')
            ->limit(15)
            ->get();

        return view('pos::shift.show', [
            'shift' => $shift,
            'totals' => $shift ? $shiftTotals->forShift($shift) : null,
            'tab' => $tab,
            'counts' => $list['counts'],
            'invoices' => $list['invoices'],
            'selectedInvoice' => $selectedInvoice,
            'history' => $history,
            'inventoryRows' => $inventory->fetch(),
            'kitSizes' => $settings->intList(SettingKey::KitSizes),
            'isOwner' => $user->is_owner,
        ]);
    }

    public function close(CloseShiftRequest $request, PosShift $shift, CloseShift $closeShift): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        try {
            $closeShift->execute(
                $shift,
                $user,
                (string) $request->validated('counted_cash'),
                $request->validated('close_note'),
            );
        } catch (SaleNotAllowed $e) {
            return back()->withErrors(['close' => $e->getMessage()])->withInput();
        }

        return to_route('pos.shift.show', ['shift' => $shift->id])
            ->with('status', __('pos::messages.flash.shift_closed'));
    }
}
