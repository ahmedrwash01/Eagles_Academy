<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Http\Controllers;

use App\Modules\Notifications\Actions\CancelScheduledNotification;
use App\Modules\Notifications\Actions\RetryFailedPushes;
use App\Modules\Notifications\Models\AppNotification;
use DomainException;
use Illuminate\Http\RedirectResponse;

final class NotificationActionController
{
    public function cancel(AppNotification $notification, CancelScheduledNotification $action): RedirectResponse
    {
        try {
            $action->handle($notification);
        } catch (DomainException $e) {
            return redirect()->route('notifications.show', $notification)->with('error', $e->getMessage());
        }

        return redirect()->route('notifications.show', $notification)
            ->with('status', __('notifications::messages.flash.cancelled'));
    }

    public function retry(AppNotification $notification, RetryFailedPushes $action): RedirectResponse
    {
        $action->handle($notification);

        return redirect()->route('notifications.show', $notification)
            ->with('status', __('notifications::messages.flash.retried'));
    }
}
