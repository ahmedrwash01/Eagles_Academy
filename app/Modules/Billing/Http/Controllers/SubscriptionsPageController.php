<?php

declare(strict_types=1);

namespace App\Modules\Billing\Http\Controllers;

use App\Modules\Access\Enums\PageKey;
use App\Modules\Access\Models\User;
use App\Modules\Access\Services\AccessService;
use App\Modules\Billing\Enums\ProofRejectionReason;
use App\Modules\Billing\Models\Payment;
use App\Modules\Billing\Models\SubscriptionPlan;
use App\Modules\Billing\Queries\BillingRowsQuery;
use App\Modules\Billing\Queries\SubscriptionStats;
use App\Modules\Billing\Services\BillingRulesProvider;
use App\Modules\PrivateBookings\Enums\PrivateLocation;
use App\Modules\PrivateBookings\Models\PrivatePackage;
use App\Modules\Settings\Enums\SettingKey;
use App\Modules\Settings\Services\SettingsRepository;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

final class SubscriptionsPageController
{
    public function __invoke(
        Request $request,
        SubscriptionStats $stats,
        BillingRowsQuery $rowsQuery,
        BillingRulesProvider $rulesProvider,
        SettingsRepository $settings,
        AccessService $access,
    ): View {
        /** @var User $user */
        $user = $request->user();
        $tab = $request->string('tab')->toString() ?: 'all';
        if (! in_array($tab, ['all', 'needs_action', 'late', 'frozen'], true)) {
            $tab = 'all';
        }

        $list = $rowsQuery->fetch($tab, 10);
        $plans = SubscriptionPlan::query()->orderBy('duration_months')->get();
        $packages = PrivatePackage::query()->orderBy('location')->orderBy('sessions_count')->get();

        $monthly = $plans->firstWhere('duration_months', 1);
        $quarterly = $plans->firstWhere('duration_months', 3);
        $quarterlySaving = ($monthly !== null && $quarterly !== null)
            ? max(0.0, ((float) $monthly->price * 3) - (float) $quarterly->price)
            : 0.0;

        $reviewId = $request->integer('review');
        $reviewPayment = $reviewId > 0
            ? Payment::query()->with(['player.guardian', 'plan', 'paymentAccount', 'proofs.reviewer'])->find($reviewId)
            : null;
        $rules = $rulesProvider->get();

        return view('billing::index', [
            'stats' => $stats->fetch(),
            'tab' => $tab,
            'counts' => $list['counts'],
            'rows' => $list['rows'],
            'plans' => $plans,
            'inPitchPackages' => $packages->where('location', PrivateLocation::InPitch)->values(),
            'outsidePackages' => $packages->where('location', PrivateLocation::Outside)->values(),
            'quarterlySaving' => $quarterlySaving,
            'featuresAr' => $settings->string(SettingKey::SubscriptionFeaturesAr),
            'featuresEn' => $settings->string(SettingKey::SubscriptionFeaturesEn),
            'rules' => $rules,
            'canAccessPos' => $access->canAccess($user, PageKey::Pos),
            'reviewPayment' => $reviewPayment,
            'rejectionReasons' => ProofRejectionReason::cases(),
            'activateOnApproval' => $rules->activateOnRegistrationApproval,
        ]);
    }
}
