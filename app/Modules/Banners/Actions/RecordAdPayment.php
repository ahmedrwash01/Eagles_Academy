<?php

declare(strict_types=1);

namespace App\Modules\Banners\Actions;

use App\Modules\Banners\Exceptions\AdPaymentNotAllowed;
use App\Modules\Banners\Models\Banner;
use App\Modules\Billing\Actions\ConfirmPayment;
use App\Modules\Billing\Actions\RecordPayment;
use App\Modules\Billing\Enums\PaymentMethod;
use App\Modules\Billing\Enums\PaymentPurpose;
use App\Modules\Billing\Enums\PaymentSource;
use App\Modules\Billing\Enums\PaymentStatus;
use App\Modules\Billing\Models\Payment;
use Illuminate\Support\Facades\DB;

final class RecordAdPayment
{
    public function __construct(
        private readonly RecordPayment $recordPayment,
        private readonly ConfirmPayment $confirmPayment,
    ) {}

    public function handle(Banner $banner, PaymentMethod $method, int $userId): Payment
    {
        if ($banner->payment_id !== null || $banner->ad_value === null || (float) $banner->ad_value <= 0) {
            throw new AdPaymentNotAllowed(__('banners::messages.errors.ad_payment_not_allowed'));
        }

        if (! in_array($method, [PaymentMethod::Cash, PaymentMethod::BankTransfer], true)) {
            throw new AdPaymentNotAllowed(__('banners::messages.errors.invalid_ad_method'));
        }

        return DB::transaction(function () use ($banner, $method, $userId): Payment {
            $payment = $this->recordPayment->execute(
                purpose: PaymentPurpose::Banner,
                amount: (string) $banner->ad_value,
                method: $method,
                source: PaymentSource::Manual,
                description: 'Banner ad - '.($banner->advertiser ?? $banner->title_ar),
            );

            if ($payment->status === PaymentStatus::AwaitingProof) {
                $payment->forceFill(['status' => PaymentStatus::UnderReview])->save();
            }

            $confirmed = $this->confirmPayment->execute($payment, $userId)['payment'];
            $banner->update(['payment_id' => $confirmed->id, 'updated_by' => $userId]);

            return $confirmed;
        });
    }
}
