<?php

declare(strict_types=1);

namespace App\Modules\Banners\Http\Controllers;

use App\Modules\Access\Models\User;
use App\Modules\Banners\Actions\RecordAdPayment;
use App\Modules\Banners\Exceptions\AdPaymentNotAllowed;
use App\Modules\Banners\Http\Requests\RecordAdPaymentRequest;
use App\Modules\Banners\Models\Banner;
use App\Modules\Billing\Enums\PaymentMethod;
use Illuminate\Http\RedirectResponse;

final class AdPaymentController
{
    public function store(RecordAdPaymentRequest $request, Banner $banner, RecordAdPayment $action): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        try {
            $action->handle($banner, PaymentMethod::from($request->string('method')->toString()), $user->id);
        } catch (AdPaymentNotAllowed $e) {
            return redirect()->route('banners.index', ['banner' => $banner->id])
                ->with('error', $e->getMessage());
        }

        return redirect()->route('banners.index', ['banner' => $banner->id])
            ->with('status', __('banners::messages.flash.ad_payment_recorded'));
    }
}
