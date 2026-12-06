<?php

declare(strict_types=1);

namespace App\Modules\Billing;

use App\Modules\Access\Models\User;
use App\Modules\Billing\Activity\PaymentConfirmedActivityRule;
use App\Modules\Billing\Activity\PaymentProofApprovedActivityRule;
use App\Modules\Billing\Activity\PaymentProofRejectedActivityRule;
use App\Modules\Billing\Activity\SubscriptionFrozenActivityRule;
use App\Modules\Billing\Console\DueRemindersCommand;
use App\Modules\Billing\Console\EndFreezesCommand;
use App\Modules\Billing\Console\ExpirePaymentsCommand;
use App\Modules\Billing\Console\GenerateRenewalsCommand;
use App\Modules\Billing\Console\LatePaymentRemindersCommand;
use App\Modules\Billing\Console\ProofReviewAlertsCommand;
use App\Modules\Billing\Console\PruneProofsCommand;
use App\Modules\Billing\Console\SuspendOverdueCommand;
use App\Modules\Billing\Contracts\PlayerLedgerContributor;
use App\Modules\Billing\Models\Payment;
use App\Modules\Billing\Notifications\PaymentExpiredRule;
use App\Modules\Billing\Notifications\PaymentLateRule;
use App\Modules\Billing\Notifications\PaymentProofRejectedRule;
use App\Modules\Billing\Notifications\ProofReviewOverdueRule;
use App\Modules\Billing\Notifications\SubscriptionDueRule;
use App\Modules\Billing\Notifications\SubscriptionFrozenRule;
use App\Modules\Billing\Notifications\SubscriptionUnfrozenRule;
use App\Modules\Billing\Pos\PendingPaymentDueProvider;
use App\Modules\Billing\Pos\PendingPaymentSaleHandler;
use App\Modules\Billing\Pos\SubscriptionDueProvider;
use App\Modules\Billing\Pos\SubscriptionDueSaleHandler;
use App\Modules\Billing\Pos\SubscriptionPlanSaleHandler;
use App\Modules\Billing\Profile\PaymentsSection;
use App\Modules\Billing\Providers\SubscriptionsBadgeProvider;
use App\Modules\Billing\Queries\PlayerLedger;
use App\Modules\Billing\Support\SubscriptionRules;
use App\Modules\Players\Profile\Contracts\ProfileSection;
use App\Modules\Shared\Contracts\NavBadgeProvider;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\ServiceProvider;

final class BillingServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(PlayerLedger::class, static function (Application $app): PlayerLedger {
            /** @var iterable<PlayerLedgerContributor> $contributors */
            $contributors = $app->tagged('billing.player_ledger_contributors');

            return new PlayerLedger($app->make(SubscriptionRules::class), $contributors);
        });
        $this->app->tag(SubscriptionsBadgeProvider::class, NavBadgeProvider::class);
        $this->app->tag([
            PaymentConfirmedActivityRule::class,
            PaymentProofApprovedActivityRule::class,
            PaymentProofRejectedActivityRule::class,
            SubscriptionFrozenActivityRule::class,
        ], 'activity.rules');
        $this->app->tag(PaymentsSection::class, ProfileSection::class);
        $this->app->tag([
            SubscriptionPlanSaleHandler::class,
            SubscriptionDueSaleHandler::class,
            PendingPaymentSaleHandler::class,
        ], 'pos.sale_handlers');
        $this->app->tag([
            SubscriptionDueProvider::class,
            PendingPaymentDueProvider::class,
        ], 'pos.due_providers');

        $this->commands([
            GenerateRenewalsCommand::class,
            SuspendOverdueCommand::class,
            ExpirePaymentsCommand::class,
            EndFreezesCommand::class,
            DueRemindersCommand::class,
            LatePaymentRemindersCommand::class,
            ProofReviewAlertsCommand::class,
            PruneProofsCommand::class,
        ]);

        $this->app->tag([
            SubscriptionDueRule::class,
            PaymentLateRule::class,
            SubscriptionFrozenRule::class,
            SubscriptionUnfrozenRule::class,
            PaymentProofRejectedRule::class,
            PaymentExpiredRule::class,
            ProofReviewOverdueRule::class,
        ], 'notifications.rules');
    }

    public function boot(): void
    {
        Relation::morphMap([
            'payment' => Payment::class,
            'user' => User::class,
        ]);

        $this->callAfterResolving(Schedule::class, static function (Schedule $schedule): void {
            $schedule->command(EndFreezesCommand::class)->dailyAt('00:10')->withoutOverlapping();
            $schedule->command(GenerateRenewalsCommand::class)->dailyAt('02:00')->withoutOverlapping();
            $schedule->command(SuspendOverdueCommand::class)->dailyAt('03:00')->withoutOverlapping();
            $schedule->command(DueRemindersCommand::class)->dailyAt('09:00')->withoutOverlapping();
            $schedule->command(LatePaymentRemindersCommand::class)->dailyAt('10:00')->withoutOverlapping();
            $schedule->command(ExpirePaymentsCommand::class)->hourly()->withoutOverlapping();
            $schedule->command(ProofReviewAlertsCommand::class)->hourly()->withoutOverlapping();
            $schedule->command(PruneProofsCommand::class)->monthlyOn(1, '04:00')->withoutOverlapping();
        });
    }
}
