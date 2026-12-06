<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Api\V1\Support\ApiActor;
use App\Http\Api\V1\Support\ApiIdempotency;
use App\Http\Api\V1\Support\PlayerAccess;
use App\Modules\Billing\Actions\InitiatePayment;
use App\Modules\Billing\Actions\RecordPayment;
use App\Modules\Billing\Actions\SubmitPaymentProof;
use App\Modules\Billing\Enums\PaymentMethod;
use App\Modules\Billing\Enums\PaymentPurpose;
use App\Modules\Billing\Enums\PaymentSource;
use App\Modules\Billing\Enums\PaymentStatus;
use App\Modules\Billing\Enums\SubscriptionStatus;
use App\Modules\Billing\Models\Payment;
use App\Modules\Billing\Models\PaymentAccount;
use App\Modules\Billing\Models\Subscription;
use App\Modules\Billing\Models\SubscriptionPlan;
use App\Modules\Billing\Services\BillingRulesProvider;
use App\Modules\Billing\Services\SiblingDiscount;
use App\Modules\Players\Enums\PlayerStatus;
use App\Modules\Players\Models\Player;
use App\Modules\PrivateBookings\Enums\PrivateLocation;
use App\Modules\PrivateBookings\Models\PrivateBooking;
use App\Modules\PrivateBookings\Models\PrivatePackage;
use App\Modules\Trips\Enums\RegistrationStatus;
use App\Modules\Trips\Models\Trip;
use App\Modules\Trips\Models\TripRegistration;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

final class PaymentController
{
    public function store(
        Request $request,
        InitiatePayment $initiatePayment,
        RecordPayment $recordPayment,
        SiblingDiscount $siblingDiscount,
        BillingRulesProvider $rulesProvider,
    ): JsonResponse {
        if ($cached = ApiIdempotency::recall($request, 'payments.store')) {
            return $cached;
        }

        $validated = $request->validate([
            'player_id' => ['required'],
            'kind' => ['required', 'in:subscription,privateTraining,trip'],
            'title' => ['required', 'string', 'max:200'],
            'amount' => ['required', 'numeric', 'min:1'],
            'reference' => ['required', 'string', 'max:100'],
            'method' => ['required', Rule::in(array_column(PaymentMethod::cases(), 'value'))],
            'payment_account_id' => ['nullable', 'integer', 'exists:payment_accounts,id'],
        ]);

        $player = PlayerAccess::resolveOwnedPlayer($request, (string) $validated['player_id']);
        $method = PaymentMethod::from((string) $validated['method']);

        if ($method === PaymentMethod::Cash && ! $rulesProvider->get()->acceptCashAtAcademy) {
            throw ValidationException::withMessages([
                'method' => [app()->getLocale() === 'en'
                    ? 'Cash payment at the academy is currently disabled.'
                    : 'الدفع نقداً في الأكاديمية غير متاح حالياً.'],
            ]);
        }

        $account = null;
        if ($request->filled('payment_account_id')) {
            $account = PaymentAccount::query()
                ->where('is_active', true)
                ->findOrFail((int) $validated['payment_account_id']);
        } elseif ($method->requiresAccount()) {
            $account = PaymentAccount::query()
                ->where('is_active', true)
                ->where('show_in_app', true)
                ->where('type', $method->value)
                ->forBranch($player->branch_id)
                ->orderBy('sort_order')
                ->first();

            if ($account === null) {
                throw ValidationException::withMessages([
                    'payment_account_id' => [app()->getLocale() === 'en'
                        ? 'No active payment account is configured for this method.'
                        : 'لا يوجد حساب دفع نشط مضاف لهذه الطريقة حالياً.'],
                ]);
            }
        }

        $kind = (string) $validated['kind'];
        $reference = (string) $validated['reference'];
        $clientAmount = (float) $validated['amount'];

        try {
            $payment = match ($kind) {
                'subscription' => $this->handleSubscriptionPayment(
                    $player,
                    $reference,
                    $clientAmount,
                    $method,
                    $account,
                    $initiatePayment,
                    $siblingDiscount,
                ),
                'privateTraining' => $this->handlePrivateTrainingPayment(
                    $player,
                    $reference,
                    $clientAmount,
                    $method,
                    $account,
                    $initiatePayment,
                    $recordPayment,
                ),
                default => $this->handleTripPayment(
                    $player,
                    $reference,
                    $clientAmount,
                    $method,
                    $account,
                    $recordPayment,
                ),
            };
        } catch (DomainException $e) {
            throw ValidationException::withMessages(['reference' => [$e->getMessage()]]);
        }

        $body = [
            'data' => [
                'payment_id' => (string) $payment->id,
                'receipt_id' => 'R-'.$payment->created_at?->format('ym').'-'.str_pad((string) $payment->id, 4, '0', STR_PAD_LEFT),
                'amount' => (float) $payment->amount,
                'status' => $payment->status === PaymentStatus::Confirmed ? 'paid' : 'pending',
                'account_activated' => false,
                'fawry_code' => null,
            ],
        ];

        ApiIdempotency::store($request, 'payments.store', $body, 201);

        return response()->json($body, 201);
    }

    public function uploadProof(
        Request $request,
        string $paymentId,
        SubmitPaymentProof $submitProof,
    ): JsonResponse {
        $payment = Payment::withoutBranchScope()->findOrFail((int) $paymentId);
        abort_if($payment->player_id === null, 404, __('Not found.'));

        PlayerAccess::resolveOwnedPlayer($request, $payment->player_id);

        $validated = $request->validate([
            'proof' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
            'payment_account_id' => ['nullable', 'integer', 'exists:payment_accounts,id'],
            'reference_number' => ['nullable', 'string', 'max:100'],
            'sender_phone' => ['nullable', 'string', 'max:40'],
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        if ($request->filled('payment_account_id')) {
            $payment->forceFill(['payment_account_id' => (int) $validated['payment_account_id']])->save();
        }

        /** @var UploadedFile $file */
        $file = $request->file('proof');
        $actor = ApiActor::resolve($request);

        try {
            $proof = $submitProof->execute(
                payment: $payment,
                file: $file,
                amountClaimed: (string) $payment->amount,
                paidOn: now('Africa/Cairo'),
                source: PaymentSource::App,
                referenceNumber: $validated['reference_number'] ?? null,
                payerName: $validated['sender_phone'] ?? null,
                note: $validated['note'] ?? null,
                submittedBy: $actor,
            );
        } catch (DomainException $e) {
            throw ValidationException::withMessages(['proof' => [$e->getMessage()]]);
        }

        return response()->json([
            'data' => [
                'payment_id' => (string) $payment->id,
                'proof_id' => (string) $proof->id,
                'proof_status' => 'pending_review',
            ],
        ], 201);
    }

    private function handleSubscriptionPayment(
        Player $player,
        string $reference,
        float $clientAmount,
        PaymentMethod $method,
        ?PaymentAccount $account,
        InitiatePayment $initiatePayment,
        SiblingDiscount $siblingDiscount,
    ): Payment {
        $plan = SubscriptionPlan::query()->where('code', $reference)->where('is_active', true)->first();
        if ($plan === null) {
            throw ValidationException::withMessages([
                'reference' => [app()->getLocale() === 'en' ? 'Invalid subscription plan.' : 'خطة الاشتراك غير صالحة.'],
            ]);
        }

        $unpaidSub = Subscription::query()
            ->where('player_id', $player->id)
            ->where('plan_id', $plan->id)
            ->where('status', SubscriptionStatus::Unpaid)
            ->orderBy('due_on')
            ->first();

        $expectedAmount = $unpaidSub !== null
            ? (float) $unpaidSub->amount
            : (float) $siblingDiscount->forPlayer($player, $plan->price)['net'];

        $this->assertAmountMatches($expectedAmount, $clientAmount);

        $purpose = $player->status === PlayerStatus::Pending
            ? PaymentPurpose::Registration
            : PaymentPurpose::Subscription;

        $this->assertNoPendingDuplicate($player, $purpose, $expectedAmount);

        if ($unpaidSub !== null) {
            return $initiatePayment->forSubscription($unpaidSub, $method, PaymentSource::App, $account);
        }

        return $initiatePayment->forRegistration(
            player: $player,
            plan: $plan,
            expectedAmount: number_format($expectedAmount, 2, '.', ''),
            method: $method,
            source: PaymentSource::App,
            account: $account,
        );
    }

    private function handlePrivateTrainingPayment(
        Player $player,
        string $reference,
        float $clientAmount,
        PaymentMethod $method,
        ?PaymentAccount $account,
        InitiatePayment $initiatePayment,
        RecordPayment $recordPayment,
    ): Payment {
        PlayerAccess::assertActive($player);

        $bookingId = str_starts_with($reference, 'pb-') ? (int) substr($reference, 3) : (ctype_digit($reference) ? (int) $reference : null);
        if ($bookingId !== null) {
            $booking = PrivateBooking::withoutBranchScope()
                ->where('player_id', $player->id)
                ->findOrFail($bookingId);

            $this->assertAmountMatches((float) $booking->amount, $clientAmount);
            $this->assertNoPendingDuplicate($player, PaymentPurpose::PrivatePackage, (float) $booking->amount);

            return $initiatePayment->forPrivateBooking($booking, $method, PaymentSource::App, $account);
        }

        if (! preg_match('/^(inside|outside)-(\d+)$/', $reference, $matches)) {
            throw ValidationException::withMessages([
                'reference' => [app()->getLocale() === 'en' ? 'Invalid private training offer.' : 'عرض التدريب الخاص غير صالح.'],
            ]);
        }

        $location = $matches[1] === 'inside' ? PrivateLocation::InPitch : PrivateLocation::Outside;
        $sessions = (int) $matches[2];
        $package = PrivatePackage::query()
            ->where('location', $location)
            ->where('sessions_count', $sessions)
            ->where('is_active', true)
            ->firstOrFail();

        $expectedAmount = (float) $package->price;
        $this->assertAmountMatches($expectedAmount, $clientAmount);
        $this->assertNoPendingDuplicate($player, PaymentPurpose::PrivatePackage, $expectedAmount);

        return $recordPayment->execute(
            purpose: PaymentPurpose::PrivatePackage,
            amount: number_format($expectedAmount, 2, '.', ''),
            method: $method,
            source: PaymentSource::App,
            player: $player,
            description: $location->value.'-'.$sessions,
            account: $account,
        );
    }

    private function handleTripPayment(
        Player $player,
        string $reference,
        float $clientAmount,
        PaymentMethod $method,
        ?PaymentAccount $account,
        RecordPayment $recordPayment,
    ): Payment {
        PlayerAccess::assertActive($player);

        $tripId = str_starts_with($reference, 'tr-') ? (int) substr($reference, 3) : (int) $reference;

        return DB::transaction(function () use ($player, $tripId, $clientAmount, $method, $account, $recordPayment): Payment {
            $trip = Trip::withoutBranchScope()->lockForUpdate()->findOrFail($tripId);

            $confirmedCount = TripRegistration::query()
                ->where('trip_id', $trip->id)
                ->where('status', RegistrationStatus::Registered)
                ->count();

            if ($confirmedCount >= $trip->seats_total) {
                throw ValidationException::withMessages([
                    'reference' => [app()->getLocale() === 'en' ? 'This trip is fully booked.' : 'هذه الرحلة مكتملة العدد.'],
                ]);
            }

            $expectedAmount = (float) $trip->price;
            $this->assertAmountMatches($expectedAmount, $clientAmount);
            $this->assertNoPendingDuplicate($player, PaymentPurpose::Trip, $expectedAmount);

            $payment = $recordPayment->execute(
                purpose: PaymentPurpose::Trip,
                amount: number_format($expectedAmount, 2, '.', ''),
                method: $method,
                source: PaymentSource::App,
                player: $player,
                description: $trip->title,
                account: $account,
            );

            TripRegistration::query()->updateOrCreate(
                ['trip_id' => $trip->id, 'player_id' => $player->id],
                [
                    'payment_id' => $payment->id,
                    'status' => RegistrationStatus::Registered,
                    'registered_at' => now(),
                ],
            );

            return $payment;
        });
    }

    private function assertAmountMatches(float $expected, float $actual): void
    {
        if (abs($expected - $actual) > 0.01) {
            throw ValidationException::withMessages([
                'amount' => [app()->getLocale() === 'en'
                    ? 'The amount does not match the current price.'
                    : 'المبلغ المرسل لا يطابق السعر الحالي.'],
            ]);
        }
    }

    private function assertNoPendingDuplicate(Player $player, PaymentPurpose $purpose, float $amount): void
    {
        $exists = Payment::withoutBranchScope()
            ->where('player_id', $player->id)
            ->where('purpose', $purpose->value)
            ->whereIn('status', [
                PaymentStatus::Pending->value,
                PaymentStatus::AwaitingProof->value,
                PaymentStatus::UnderReview->value,
            ])
            ->get(['amount'])
            ->contains(static fn (Payment $p): bool => abs(((float) $p->amount) - $amount) < 0.01);

        if ($exists) {
            throw ValidationException::withMessages([
                'reference' => [app()->getLocale() === 'en'
                    ? 'A pending payment request already exists for this item.'
                    : 'يوجد طلب دفع معلق بالفعل لهذا البند.'],
            ]);
        }
    }
}
