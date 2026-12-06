<?php

declare(strict_types=1);

namespace App\Modules\Billing\Actions;

use App\Modules\Billing\Enums\PaymentStatus;
use App\Modules\Billing\Enums\SubscriptionStatus;
use App\Modules\Billing\Events\SubscriptionDueSoon;
use App\Modules\Billing\Models\Subscription;
use App\Modules\Billing\Services\BillingRulesProvider;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;

final readonly class SendDueReminders
{
    public function __construct(private BillingRulesProvider $rulesProvider) {}

    /**
     * @return array{before: int, dueDay: int}
     */
    public function execute(): array
    {
        $rules = $this->rulesProvider->get();
        $today = CarbonImmutable::today();
        $beforeDate = $today->addDays($rules->reminderDaysBefore)->toDateString();

        $beforeCount = 0;
        $beforeSubs = Subscription::query()
            ->where('status', SubscriptionStatus::Unpaid)
            ->whereNull('reminded_before_at')
            ->whereDate('due_on', $beforeDate)
            ->whereDoesntHave('payment', static fn (Builder $q): Builder => $q->where('status', PaymentStatus::Pending))
            ->get();

        foreach ($beforeSubs as $sub) {
            $sub->forceFill(['reminded_before_at' => now()])->save();
            SubscriptionDueSoon::dispatch($sub->id, $sub->player_id, 'before');
            $beforeCount++;
        }

        $dueCount = 0;
        if ($rules->remindOnDueDay) {
            $dueSubs = Subscription::query()
                ->where('status', SubscriptionStatus::Unpaid)
                ->whereNull('reminded_due_at')
                ->whereDate('due_on', $today->toDateString())
                ->whereDoesntHave('payment', static fn (Builder $q): Builder => $q->where('status', PaymentStatus::Pending))
                ->get();

            foreach ($dueSubs as $sub) {
                $sub->forceFill(['reminded_due_at' => now()])->save();
                SubscriptionDueSoon::dispatch($sub->id, $sub->player_id, 'due_day');
                $dueCount++;
            }
        }

        return ['before' => $beforeCount, 'dueDay' => $dueCount];
    }
}
