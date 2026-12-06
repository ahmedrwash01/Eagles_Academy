<?php

declare(strict_types=1);

namespace App\Modules\Billing\Pos;

use App\Modules\Academy\Models\Branch;
use App\Modules\Billing\Actions\ConfirmPayment;
use App\Modules\Billing\Enums\PaymentMethod;
use App\Modules\Billing\Enums\PaymentSource;
use App\Modules\Billing\Enums\PaymentStatus;
use App\Modules\Billing\Models\Payment;
use App\Modules\Players\Models\Player;
use App\Modules\Pos\Contracts\SaleHandler;
use App\Modules\Pos\DTOs\CartLine;
use App\Modules\Pos\DTOs\QuotedLine;
use App\Modules\Pos\DTOs\SaleContext;
use App\Modules\Pos\Enums\CatalogCategory;
use App\Modules\Pos\Enums\SaleKind;
use App\Modules\Pos\Models\PosInvoiceLine;
use Illuminate\Support\Collection;

final readonly class PendingPaymentSaleHandler implements SaleHandler
{
    public function __construct(private ConfirmPayment $confirmPayment) {}

    public function kind(): SaleKind
    {
        return SaleKind::PendingPayment;
    }

    public function category(): CatalogCategory
    {
        return CatalogCategory::Subscriptions;
    }

    public function catalog(Branch $branch): Collection
    {
        return collect();
    }

    public function quote(CartLine $line, ?Player $player): QuotedLine
    {
        $payment = Payment::withoutBranchScope()->with('plan')->find($line->itemId);
        if ($payment === null || $player === null || $payment->player_id !== $player->id || $payment->status !== PaymentStatus::Pending || $payment->method !== PaymentMethod::Cash) {
            return new QuotedLine($line->kind, $line->itemId, null, 1, '0.00', '0.00', '', '', errors: [__('pos::messages.errors.invalid_due')]);
        }

        $titleAr = __('billing::messages.purposes.'.$payment->purpose->value, [], 'ar');
        $titleEn = __('billing::messages.purposes.'.$payment->purpose->value, [], 'en');

        return new QuotedLine(
            kind: $line->kind,
            itemId: $payment->id,
            size: null,
            quantity: 1,
            unitPrice: (string) $payment->amount,
            grossTotal: (string) $payment->amount,
            titleAr: is_string($titleAr) ? $titleAr : $payment->purpose->value,
            titleEn: is_string($titleEn) ? $titleEn : $payment->purpose->value,
            netTotal: (string) $payment->amount,
        );
    }

    public function settle(PosInvoiceLine $line, SaleContext $context): Payment
    {
        $payment = Payment::withoutBranchScope()->findOrFail((int) $line->item_id);
        $payment->forceFill([
            'method' => $context->method,
            'source' => PaymentSource::Pos,
            'pos_invoice_id' => $context->invoice->id,
        ])->save();

        $res = $this->confirmPayment->execute($payment, $context->cashierId, activatePlayer: true);
        $line->forceFill([
            'meta' => ['activation_error' => $res['activationError']],
            'payment_id' => $payment->id,
        ])->save();

        return $res['payment'];
    }

    public function reverse(PosInvoiceLine $line): void {}

    public function allowsWalkIn(): bool
    {
        return false;
    }

    public function isReturnable(): bool
    {
        return false;
    }
}
