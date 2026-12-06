<?php

declare(strict_types=1);

namespace App\Modules\Billing\Pos;

use App\Modules\Academy\Models\Branch;
use App\Modules\Billing\Actions\ConfirmPayment;
use App\Modules\Billing\Actions\RecordPayment;
use App\Modules\Billing\Enums\PaymentPurpose;
use App\Modules\Billing\Enums\PaymentSource;
use App\Modules\Billing\Enums\SubscriptionStatus;
use App\Modules\Billing\Models\Payment;
use App\Modules\Billing\Models\Subscription;
use App\Modules\Players\Models\Player;
use App\Modules\Pos\Contracts\SaleHandler;
use App\Modules\Pos\DTOs\CartLine;
use App\Modules\Pos\DTOs\QuotedLine;
use App\Modules\Pos\DTOs\SaleContext;
use App\Modules\Pos\Enums\CatalogCategory;
use App\Modules\Pos\Enums\SaleKind;
use App\Modules\Pos\Models\PosInvoiceLine;
use Illuminate\Support\Collection;

final readonly class SubscriptionDueSaleHandler implements SaleHandler
{
    public function __construct(
        private RecordPayment $recordPayment,
        private ConfirmPayment $confirmPayment,
    ) {}

    public function kind(): SaleKind
    {
        return SaleKind::SubscriptionDue;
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
        $sub = Subscription::query()->with('plan')->find($line->itemId);
        if ($sub === null || $player === null || $sub->player_id !== $player->id || $sub->status !== SubscriptionStatus::Unpaid) {
            return new QuotedLine($line->kind, $line->itemId, null, 1, '0.00', '0.00', '', '', errors: [__('pos::messages.errors.invalid_due')]);
        }

        $period = $sub->period_start->format('d M').' → '.$sub->period_end->format('d M Y');

        return new QuotedLine(
            kind: $line->kind,
            itemId: $sub->id,
            size: null,
            quantity: 1,
            unitPrice: (string) $sub->amount,
            grossTotal: (string) $sub->amount,
            titleAr: $sub->plan->name_ar.' ('.$sub->period_start->format('M Y').')',
            titleEn: $sub->plan->name_en.' ('.$sub->period_start->format('M Y').')',
            periodText: $period,
            netTotal: (string) $sub->amount,
        );
    }

    public function settle(PosInvoiceLine $line, SaleContext $context): Payment
    {
        $sub = Subscription::query()->with('plan')->findOrFail((int) $line->item_id);
        $payment = $this->recordPayment->execute(
            purpose: PaymentPurpose::Subscription,
            amount: (string) $line->net_total,
            method: $context->method,
            source: PaymentSource::Pos,
            player: $context->player,
            plan: $sub->plan,
            description: $sub->plan->name,
        );
        $payment->forceFill(['pos_invoice_id' => $context->invoice->id])->save();
        $sub->forceFill(['payment_id' => $payment->id])->save();
        $this->confirmPayment->execute($payment, $context->cashierId);

        $line->forceFill(['meta' => ['subscription_id' => $sub->id], 'payment_id' => $payment->id])->save();

        return $payment->refresh();
    }

    public function reverse(PosInvoiceLine $line): void
    {
        $subId = $line->meta['subscription_id'] ?? null;
        if ($subId !== null) {
            Subscription::query()->whereKey($subId)->update([
                'status' => SubscriptionStatus::Unpaid->value,
                'payment_id' => null,
            ]);
        }
    }

    public function allowsWalkIn(): bool
    {
        return false;
    }

    public function isReturnable(): bool
    {
        return true;
    }
}
