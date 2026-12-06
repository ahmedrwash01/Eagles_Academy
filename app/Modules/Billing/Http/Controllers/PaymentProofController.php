<?php

declare(strict_types=1);

namespace App\Modules\Billing\Http\Controllers;

use App\Modules\Access\Models\User;
use App\Modules\Billing\Actions\ApprovePaymentProof;
use App\Modules\Billing\Actions\CancelPayment;
use App\Modules\Billing\Actions\RejectPaymentProof;
use App\Modules\Billing\Actions\SubmitPaymentProof;
use App\Modules\Billing\Enums\PaymentSource;
use App\Modules\Billing\Enums\ProofRejectionReason;
use App\Modules\Billing\Models\Payment;
use App\Modules\Billing\Models\PaymentProof;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class PaymentProofController
{
    public function viewFile(PaymentProof $proof): StreamedResponse
    {
        $payment = Payment::query()->findOrFail($proof->payment_id);
        abort_if($proof->file_path === '' || ! Storage::disk('private')->exists($proof->file_path), 404);

        return Storage::disk('private')->response($proof->file_path, null, [
            'Content-Type' => $proof->mime,
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function store(Request $request, Payment $payment, SubmitPaymentProof $action): RedirectResponse
    {
        $data = $request->validate([
            'file' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
            'amount_claimed' => ['required', 'numeric', 'min:0.01'],
            'paid_on' => ['required', 'date'],
            'reference_number' => ['nullable', 'string', 'max:120'],
            'payer_name' => ['nullable', 'string', 'max:150'],
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        /** @var User $actor */
        $actor = $request->user();

        try {
            $action->execute(
                payment: $payment,
                file: $request->file('file'),
                amountClaimed: number_format((float) $data['amount_claimed'], 2, '.', ''),
                paidOn: Carbon::parse((string) $data['paid_on']),
                source: PaymentSource::Manual,
                referenceNumber: $data['reference_number'] ?? null,
                payerName: $data['payer_name'] ?? null,
                note: $data['note'] ?? null,
                submittedBy: $actor,
            );
        } catch (DomainException $e) {
            return redirect()->route('subscriptions.index', ['review' => $payment->id])->withErrors(['proof' => $e->getMessage()]);
        }

        return redirect()->route('subscriptions.index', ['review' => $payment->id])
            ->with('status', __('billing::messages.flash.proof_submitted'));
    }

    public function approve(Request $request, Payment $payment, ApprovePaymentProof $action): RedirectResponse
    {
        $data = $request->validate([
            'verified_in_account' => ['accepted'],
            'confirm_amount_mismatch' => ['sometimes', 'boolean'],
            'statement_reference' => ['nullable', 'string', 'max:120'],
            'duplicate_override_reason' => ['nullable', 'string', 'max:500'],
            'activate_player' => ['sometimes', 'boolean'],
        ]);

        /** @var User $actor */
        $actor = $request->user();

        try {
            $result = $action->execute(
                payment: $payment,
                reviewer: $actor,
                verifiedInAccount: true,
                activatePlayer: $request->boolean('activate_player'),
                confirmAmountMismatch: $request->boolean('confirm_amount_mismatch'),
                statementReference: $data['statement_reference'] ?? null,
                duplicateOverrideReason: $data['duplicate_override_reason'] ?? null,
            );
        } catch (DomainException $e) {
            return redirect()->route('subscriptions.index', ['review' => $payment->id])->withErrors(['proof' => $e->getMessage()]);
        }

        $flash = $result['activated']
            ? __('billing::messages.flash.proof_approved_activated')
            : __('billing::messages.flash.proof_approved');

        if ($result['activationError'] !== null) {
            return redirect()->route('subscriptions.index', ['review' => $payment->id])
                ->with('status', $flash)
                ->withErrors(['activation' => $result['activationError']]);
        }

        return redirect()->route('subscriptions.index')->with('status', $flash);
    }

    public function reject(Request $request, Payment $payment, RejectPaymentProof $action): RedirectResponse
    {
        $data = $request->validate([
            'reason' => ['required', Rule::enum(ProofRejectionReason::class)],
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        /** @var User $actor */
        $actor = $request->user();

        try {
            $action->execute(
                payment: $payment,
                reviewer: $actor,
                reason: ProofRejectionReason::from((string) $data['reason']),
                note: $data['note'] ?? null,
            );
        } catch (DomainException $e) {
            return redirect()->route('subscriptions.index', ['review' => $payment->id])->withErrors(['proof' => $e->getMessage()]);
        }

        return redirect()->route('subscriptions.index')->with('status', __('billing::messages.flash.proof_rejected'));
    }

    public function cancel(Payment $payment, CancelPayment $action): RedirectResponse
    {
        try {
            $action->execute($payment);
        } catch (DomainException $e) {
            return redirect()->route('subscriptions.index')->withErrors(['payment' => $e->getMessage()]);
        }

        return redirect()->route('subscriptions.index')->with('status', __('billing::messages.flash.payment_cancelled'));
    }
}
