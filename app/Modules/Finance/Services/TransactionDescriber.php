<?php

declare(strict_types=1);

namespace App\Modules\Finance\Services;

use App\Modules\Billing\Enums\PaymentPurpose;
use App\Modules\Billing\Models\Payment;
use App\Modules\Pos\Models\PosInvoiceLine;
use App\Modules\Shared\Support\Locale;
use Illuminate\Support\Collection;

final class TransactionDescriber
{
    /**
     * @param  Collection<int, Payment>  $payments
     * @return array<int, string>
     */
    public function describeMany(Collection $payments): array
    {
        if ($payments->isEmpty()) {
            return [];
        }

        $posLines = PosInvoiceLine::query()
            ->whereIn('payment_id', $payments->pluck('id'))
            ->get()
            ->keyBy('payment_id');

        $isAr = Locale::current() === 'ar';
        $result = [];

        foreach ($payments as $payment) {
            if ($payment->description !== null && trim($payment->description) !== '') {
                $result[$payment->id] = $payment->description;

                continue;
            }

            $player = $payment->player?->name;
            $plan = $payment->plan?->name;
            $posLine = $posLines->get($payment->id);

            $result[$payment->id] = match ($payment->purpose) {
                PaymentPurpose::Registration => __('finance::messages.tx.registration_desc', ['player' => $player ?? '—']),
                PaymentPurpose::Subscription => __('finance::messages.tx.subscription_desc', [
                    'plan' => $plan ?? __('billing::messages.purposes.subscription'),
                    'player' => $player ?? '—',
                ]),
                PaymentPurpose::PrivatePackage => __('finance::messages.tx.private_desc', ['player' => $player ?? '—']),
                PaymentPurpose::Merchandise => $posLine !== null
                    ? ($isAr ? $posLine->title_ar : $posLine->title_en).' ×'.$posLine->quantity
                    : __('billing::messages.purposes.merchandise'),
                PaymentPurpose::Trip => __('finance::messages.tx.trip_desc', ['player' => $player ?? '—']),
                PaymentPurpose::Banner => __('finance::messages.tx.banner_desc'),
            };
        }

        return $result;
    }
}
