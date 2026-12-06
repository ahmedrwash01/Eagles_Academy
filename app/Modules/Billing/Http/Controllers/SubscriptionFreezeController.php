<?php

declare(strict_types=1);

namespace App\Modules\Billing\Http\Controllers;

use App\Modules\Access\Models\User;
use App\Modules\Billing\Actions\FreezeSubscription;
use App\Modules\Billing\Actions\UnfreezeSubscription;
use App\Modules\Billing\Enums\FreezeReason;
use App\Modules\Billing\Exceptions\FreezeNotAllowed;
use App\Modules\Billing\Http\Requests\FreezeSubscriptionRequest;
use App\Modules\Billing\Models\SubscriptionFreeze;
use App\Modules\Players\Models\Player;
use Illuminate\Http\RedirectResponse;

final class SubscriptionFreezeController
{
    public function store(
        FreezeSubscriptionRequest $request,
        Player $player,
        FreezeSubscription $freeze,
    ): RedirectResponse {
        /** @var User $user */
        $user = $request->user();
        $validated = $request->validated();

        try {
            $freeze->execute(
                $player,
                FreezeReason::from((string) $validated['reason']),
                (int) $validated['days'],
                $user->id,
            );
        } catch (FreezeNotAllowed $e) {
            return back()->withErrors(['freeze' => $e->getMessage()]);
        }

        return back()->with('status', __('billing::messages.flash.frozen'));
    }

    public function destroy(
        SubscriptionFreeze $freeze,
        UnfreezeSubscription $unfreeze,
    ): RedirectResponse {
        try {
            $unfreeze->execute($freeze);
        } catch (FreezeNotAllowed $e) {
            return back()->withErrors(['freeze' => $e->getMessage()]);
        }

        return back()->with('status', __('billing::messages.flash.unfrozen'));
    }
}
