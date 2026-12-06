<?php

declare(strict_types=1);

namespace App\Modules\Pos\Http\Controllers;

use App\Modules\Access\Models\User;
use App\Modules\Pos\Actions\CancelHeldInvoice;
use App\Modules\Pos\Actions\ReturnInvoice;
use App\Modules\Pos\Exceptions\NoOpenShift;
use App\Modules\Pos\Exceptions\ReturnNotAllowed;
use App\Modules\Pos\Exceptions\SaleNotAllowed;
use App\Modules\Pos\Http\Requests\ReturnInvoiceRequest;
use App\Modules\Pos\Models\PosInvoice;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

final class InvoiceController
{
    public function receipt(PosInvoice $invoice): View
    {
        $invoice->load(['player', 'lines', 'creator:id,name']);

        return view('pos::receipt', ['invoice' => $invoice]);
    }

    public function cancel(PosInvoice $invoice, CancelHeldInvoice $cancel): RedirectResponse
    {
        try {
            $cancel->execute($invoice);
        } catch (SaleNotAllowed $e) {
            return back()->withErrors(['invoice' => $e->getMessage()]);
        }

        return back()->with('status', __('pos::messages.flash.held_cancelled'));
    }

    public function return(ReturnInvoiceRequest $request, PosInvoice $invoice, ReturnInvoice $returnInvoice): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $validated = $request->validated();

        try {
            $returnInvoice->execute(
                $invoice,
                $user,
                (string) $validated['reason'],
                $validated['manager_username'] ?? null,
                $validated['manager_password'] ?? null,
            );
        } catch (NoOpenShift|ReturnNotAllowed $e) {
            return back()->withErrors(['return' => $e->getMessage()]);
        }

        return back()->with('status', __('pos::messages.flash.invoice_returned'));
    }
}
