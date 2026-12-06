<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Api\V1\Support\PlayerAccess;
use App\Modules\Billing\Enums\PaymentStatus;
use App\Modules\Billing\Enums\SubscriptionStatus;
use App\Modules\Billing\Models\Payment;
use App\Modules\Billing\Models\Subscription;
use App\Modules\Billing\Models\SubscriptionPlan;
use App\Modules\Billing\Services\SiblingDiscount;
use App\Modules\PrivateBookings\Enums\PrivateLocation;
use App\Modules\PrivateBookings\Models\PrivatePackage;
use App\Modules\Settings\Enums\SettingKey;
use App\Modules\Settings\Services\SettingsRepository;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class PlayerSubscriptionController
{
    public function __invoke(
        Request $request,
        string $playerId,
        SiblingDiscount $siblingDiscount,
        SettingsRepository $settings,
    ): JsonResponse {
        $player = PlayerAccess::resolveOwnedPlayer($request, $playerId);
        $isEn = app()->getLocale() === 'en';
        $nowCairo = now('Africa/Cairo');

        $monthlyPlan = SubscriptionPlan::query()->where('code', 'monthly')->where('is_active', true)->first();
        $quarterlyPlan = SubscriptionPlan::query()->where('code', 'quarterly')->where('is_active', true)->first();

        $monthlyPrice = $monthlyPlan !== null ? (float) $siblingDiscount->forPlayer($player, $monthlyPlan->price)['net'] : 0.0;
        $quarterlyPrice = $quarterlyPlan !== null ? (float) $siblingDiscount->forPlayer($player, $quarterlyPlan->price)['net'] : 0.0;

        $latestSub = Subscription::query()
            ->with('plan')
            ->where('player_id', $player->id)
            ->where('status', '!=', SubscriptionStatus::Cancelled)
            ->orderByDesc('period_end')
            ->first();

        $statusPayload = null;
        if ($latestSub !== null) {
            $isPaid = $latestSub->status === SubscriptionStatus::Paid;
            $statusPayload = [
                'plan' => $latestSub->plan !== null ? $latestSub->plan->code : 'monthly',
                'paid' => $isPaid,
                'due_date' => ($isPaid ? $latestSub->period_end->copy()->addDay() : $latestSub->due_on)
                    ->startOfDay()
                    ->shiftTimezone('Africa/Cairo')
                    ->toIso8601String(),
                'amount' => (float) $latestSub->amount,
            ];
        } else {
            $statusPayload = [
                'plan' => 'monthly',
                'paid' => false,
                'due_date' => $nowCairo->copy()->startOfDay()->toIso8601String(),
                'amount' => $monthlyPrice,
            ];
        }

        $perksRaw = $settings->string($isEn ? SettingKey::SubscriptionFeaturesEn : SettingKey::SubscriptionFeaturesAr);
        $perks = array_values(array_filter(array_map('trim', preg_split('/[\r\n-]+/', $perksRaw) ?: [])));

        $packages = PrivatePackage::query()
            ->where('is_active', true)
            ->orderBy('location')
            ->orderBy('sessions_count')
            ->get()
            ->groupBy(static fn (PrivatePackage $pkg): string => $pkg->location === PrivateLocation::InPitch ? 'inside' : 'outside');

        $privateOffers = [];
        foreach (['inside', 'outside'] as $type) {
            if (! $packages->has($type)) {
                continue;
            }

            $privateOffers[] = [
                'type' => $type,
                'title' => $isEn ? 'Private training' : 'تدريب خاص',
                'subtitle' => $type === 'inside'
                    ? ($isEn ? 'At the academy pitches' : 'داخل ملاعب الأكاديمية')
                    : ($isEn ? 'Off-site · at a place you choose' : 'خارج الأكاديمية · في المكان الذي تختاره'),
                'tiers' => $packages->get($type)?->map(static fn (PrivatePackage $pkg): array => [
                    'sessions' => $pkg->sessions_count,
                    'price' => (float) $pkg->price,
                ])->values()->all() ?? [],
            ];
        }

        $history = Payment::withoutBranchScope()
            ->where('player_id', $player->id)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get()
            ->map(static fn (Payment $payment): array => [
                'id' => (string) $payment->id,
                'title' => $payment->description ?? __($payment->purpose->labelKey()),
                'date' => ($payment->paid_at ?? $payment->created_at)?->copy()->timezone('Africa/Cairo')->toDateString(),
                'method' => $payment->method->value,
                'amount' => (float) $payment->amount,
                'status' => match ($payment->status) {
                    PaymentStatus::Confirmed => 'paid',
                    PaymentStatus::Refunded => 'refunded',
                    PaymentStatus::Rejected, PaymentStatus::Cancelled, PaymentStatus::Expired => 'rejected',
                    default => 'pending',
                },
            ])
            ->all();

        return response()->json([
            'data' => [
                'status' => $statusPayload,
                'subscription_offer' => [
                    'monthly' => $monthlyPrice,
                    'quarterly' => $quarterlyPrice,
                    'perks' => $perks,
                ],
                'private_offers' => $privateOffers,
                'history' => $history,
            ],
        ]);
    }
}
