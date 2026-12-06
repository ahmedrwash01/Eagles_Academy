<?php

declare(strict_types=1);

namespace App\Modules\Shared\Database\Seeders;

use App\Modules\Academy\Models\Branch;
use App\Modules\Access\Models\User;
use App\Modules\Billing\Enums\FreezeReason;
use App\Modules\Billing\Enums\PaymentMethod;
use App\Modules\Billing\Enums\PaymentPurpose;
use App\Modules\Billing\Enums\PaymentSource;
use App\Modules\Billing\Enums\PaymentStatus;
use App\Modules\Billing\Enums\SubscriptionStatus;
use App\Modules\Billing\Models\OfferPriceChange;
use App\Modules\Billing\Models\Payment;
use App\Modules\Billing\Models\Subscription;
use App\Modules\Billing\Models\SubscriptionFreeze;
use App\Modules\Billing\Models\SubscriptionPlan;
use App\Modules\Players\Enums\PlayerStatus;
use App\Modules\Players\Enums\SuspensionSource;
use App\Modules\Players\Models\Player;

final class DemoBillingSeeder
{
    public function seed(Branch $branch, User $owner): void
    {
        if (SubscriptionFreeze::query()->whereHas('player', static fn ($q) => $q->withoutBranchScope()->where('branch_id', $branch->id))->exists()) {
            return;
        }

        $monthlyPlan = SubscriptionPlan::query()->where('duration_months', 1)->first();
        if ($monthlyPlan === null) {
            return;
        }

        $pendingPlayers = Player::withoutBranchScope()
            ->where('branch_id', $branch->id)
            ->where('status', PlayerStatus::Pending)
            ->orderBy('id')
            ->take(4)
            ->get()
            ->values();

        foreach ([0, 1] as $idx) {
            if (($p = $pendingPlayers->get($idx)) !== null) {
                Payment::withoutBranchScope()->create([
                    'branch_id' => $branch->id, 'player_id' => $p->id, 'plan_id' => $monthlyPlan->id,
                    'purpose' => PaymentPurpose::Registration, 'amount' => $monthlyPlan->price,
                    'method' => PaymentMethod::Cash, 'status' => PaymentStatus::Pending, 'source' => PaymentSource::App,
                ]);
            }
        }

        if (($p2 = $pendingPlayers->get(2)) !== null) {
            Payment::withoutBranchScope()->create([
                'branch_id' => $branch->id, 'player_id' => $p2->id, 'plan_id' => $monthlyPlan->id,
                'purpose' => PaymentPurpose::Registration, 'amount' => $monthlyPlan->price,
                'method' => PaymentMethod::BankTransfer, 'status' => PaymentStatus::AwaitingProof, 'source' => PaymentSource::App,
                'expires_at' => now()->addHours(36),
            ]);
        }

        if (($p3 = $pendingPlayers->get(3)) !== null) {
            $p3->forceFill(['health_certificate_path' => null])->save();
            Payment::withoutBranchScope()->create([
                'branch_id' => $branch->id, 'player_id' => $p3->id, 'plan_id' => $monthlyPlan->id,
                'purpose' => PaymentPurpose::Registration, 'amount' => $monthlyPlan->price,
                'method' => PaymentMethod::Card, 'status' => PaymentStatus::Confirmed, 'source' => PaymentSource::App,
                'paid_at' => now()->subHours(5), 'confirmed_by' => $owner->id,
            ]);
        }

        $activePlayers = Player::withoutBranchScope()
            ->where('branch_id', $branch->id)
            ->where('status', PlayerStatus::Active)
            ->orderBy('id')
            ->take(6)
            ->get()
            ->values();

        if (($expPlayer = $activePlayers->get(0)) !== null) {
            Payment::withoutBranchScope()->create([
                'branch_id' => $branch->id, 'player_id' => $expPlayer->id, 'plan_id' => $monthlyPlan->id,
                'purpose' => PaymentPurpose::Subscription, 'amount' => $monthlyPlan->price,
                'method' => PaymentMethod::BankTransfer, 'status' => PaymentStatus::Expired, 'source' => PaymentSource::App,
                'expires_at' => now()->subHours(6),
            ]);
        }

        foreach ([[1, FreezeReason::Injury, 14], [2, FreezeReason::Travel, 10]] as [$pIdx, $reason, $days]) {
            $fp = $activePlayers->get($pIdx);
            $sub = $fp ? Subscription::query()->where('player_id', $fp->id)->orderByDesc('period_end')->first() : null;
            if ($fp === null || $sub === null) {
                continue;
            }
            SubscriptionFreeze::query()->create([
                'subscription_id' => $sub->id, 'player_id' => $fp->id, 'reason' => $reason,
                'starts_on' => now()->subDays(2)->toDateString(), 'ends_on' => now()->addDays($days)->toDateString(),
                'created_by' => $owner->id,
            ]);
            $sub->forceFill(['frozen_from_status' => $sub->status->value, 'status' => SubscriptionStatus::Frozen])->save();
            $fp->forceFill(['status' => PlayerStatus::Frozen])->save();
        }

        if (($sib = $activePlayers->get(3)) !== null) {
            $sibSub = Subscription::query()->where('player_id', $sib->id)->orderByDesc('period_end')->first();
            $sibSub?->forceFill(['discount_amount' => '80.00', 'amount' => '720.00'])->save();
        }

        $overdueSubs = Subscription::query()
            ->where('status', SubscriptionStatus::Unpaid)
            ->whereHas('player', static fn ($q) => $q->withoutBranchScope()->where('branch_id', $branch->id)->where('status', PlayerStatus::Active))
            ->take(2)
            ->get();

        foreach ($overdueSubs as $sub) {
            $sub->forceFill(['due_on' => now()->subDays(20)->toDateString()])->save();
            $sub->player->forceFill([
                'status' => PlayerStatus::Suspended,
                'suspension_reason' => __('billing::messages.auto_suspend_reason'),
                'suspension_source' => SuspensionSource::Billing,
            ])->save();
        }

        if (! OfferPriceChange::query()->exists()) {
            OfferPriceChange::query()->create([
                'subject_type' => 'plan', 'subject_id' => $monthlyPlan->id,
                'old_price' => '750.00', 'new_price' => $monthlyPlan->price,
                'changed_by' => $owner->id, 'created_at' => now()->subDays(12),
            ]);
        }
    }
}
