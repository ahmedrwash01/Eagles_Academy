<?php

declare(strict_types=1);

namespace App\Modules\Billing\Http\Controllers;

use App\Modules\Billing\Actions\RemindSubscription;
use App\Modules\Billing\Exceptions\ReminderCooldownException;
use App\Modules\Billing\Models\Subscription;
use Illuminate\Http\RedirectResponse;

final class RemindSubscriptionController
{
    public function __invoke(Subscription $subscription, RemindSubscription $action): RedirectResponse
    {
        try {
            $action->execute($subscription);
        } catch (ReminderCooldownException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', __('billing::messages.reminder_queued'));
    }
}
