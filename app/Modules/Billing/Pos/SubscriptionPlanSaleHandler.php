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
use App\Modules\Billing\Models\SubscriptionPlan;
use App\Modules\Billing\Services\BillingCalendar;
use App\Modules\Players\Models\Player;
use App\Modules\Pos\Contracts\SaleHandler;
use App\Modules\Pos\DTOs\CartLine;
use App\Modules\Pos\DTOs\CatalogItem;
use App\Modules\Pos\DTOs\QuotedLine;
use App\Modules\Pos\DTOs\SaleContext;
use App\Modules\Pos\Enums\CatalogCategory;
use App\Modules\Pos\Enums\SaleKind;
use App\Modules\Pos\Models\PosInvoiceLine;
use Illuminate\Support\Collection;

final readonly class SubscriptionPlanSaleHandler implements SaleHandler
{
    public function __construct(
        private BillingCalendar $calendar,
        private RecordPayment $recordPayment,
        private ConfirmPayment $confirmPayment,
    ) {}

    public function kind(): SaleKind
    {
        return SaleKind::SubscriptionPlan;
    }

    public function category(): CatalogCategory
    {
        return CatalogCategory::Subscriptions;
    }

    public function catalog(Branch $branch): Collection
    {
        return SubscriptionPlan::query()
            ->where('is_active', true)
            ->orderBy('duration_months')
            ->get()
            ->map(static fn (SubscriptionPlan $plan): CatalogItem => new CatalogItem(
                kind: SaleKind::SubscriptionPlan,
                category: CatalogCategory::Subscriptions,
                itemId: $plan->id,
                name: $plan->name,
                subtitle: __('pos::messages.catalog.months', ['count' => $plan->duration_months]),
                price: (string) $plan->price,
                tag: __('pos::messages.catalog.subscription_tag'),
                allowsWalkIn: false,
            ));
    }

    public function quote(CartLine $line, ?Player $player): QuotedLine
    {
        $plan = SubscriptionPlan::query()->find($line->itemId);
        if ($plan === null || $line->quantity < 1) {
            return new QuotedLine($line->kind, $line->itemId, null, $line->quantity, '0.00', '0.00', '', '', errors: [__('pos::messages.errors.invalid_item')]);
        }

        $gross = number_format(((float) $plan->price) * $line->quantity, 2, '.', '');
        $periodText = null;
        if ($player !== null) {
            $latest = Subscription::query()->where('player_id', $player->id)->where('status', '!=', SubscriptionStatus::Cancelled)->orderByDesc('period_end')->first();
            $first = $latest ? $this->calendar->nextPeriod($latest, $plan) : $this->calendar->firstPeriod(now(), $plan);
            $periodText = $first['period_start']->format('d M').' → '.$first['period_end']->format('d M Y');
        }

        return new QuotedLine(
            kind: $line->kind,
            itemId: $plan->id,
            size: null,
            quantity: $line->quantity,
            unitPrice: (string) $plan->price,
            grossTotal: $gross,
            titleAr: $plan->name_ar,
            titleEn: $plan->name_en,
            periodText: $periodText,
            netTotal: $gross,
            eligibleForSiblingDiscount: true,
        );
    }

    public function settle(PosInvoiceLine $line, SaleContext $context): Payment
    {
        $plan = SubscriptionPlan::query()->findOrFail((int) $line->item_id);
        $player = $context->player;

        $payment = $this->recordPayment->execute(
            PaymentPurpose::Subscription, (string) $line->net_total, $context->method,
            PaymentSource::Pos, $player, $plan, null, null, $plan->name,
        );
        $payment->forceFill(['pos_invoice_id' => $context->invoice->id])->save();
        $this->confirmPayment->execute($payment, $context->cashierId);

        $createdIds = [];
        if ($player !== null) {
            $latest = Subscription::query()->where('player_id', $player->id)->where('status', '!=', SubscriptionStatus::Cancelled)->orderByDesc('period_end')->first();
            $perPeriod = number_format(((float) $line->net_total) / max(1, $line->quantity), 2, '.', '');
            $perDiscount = number_format(((float) $line->discount_share) / max(1, $line->quantity), 2, '.', '');

            for ($i = 0; $i < $line->quantity; $i++) {
                $dates = $latest ? $this->calendar->nextPeriod($latest, $plan) : $this->calendar->firstPeriod(now(), $plan);
                $sub = Subscription::query()->create([
                    'player_id' => $player->id, 'plan_id' => $plan->id,
                    'period_start' => $dates['period_start'], 'period_end' => $dates['period_end'],
                    'due_on' => $dates['due_on'], 'amount' => $perPeriod,
                    'discount_amount' => $perDiscount, 'status' => SubscriptionStatus::Paid,
                    'payment_id' => $payment->id,
                ]);
                $createdIds[] = $sub->id;
                $latest = $sub;
            }
        }

        $line->forceFill(['meta' => ['subscription_ids' => $createdIds], 'payment_id' => $payment->id])->save();

        return $payment->refresh();
    }

    public function reverse(PosInvoiceLine $line): void
    {
        $ids = $line->meta['subscription_ids'] ?? [];
        if ($ids !== []) {
            Subscription::query()->whereIn('id', $ids)->update(['status' => SubscriptionStatus::Cancelled->value]);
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
