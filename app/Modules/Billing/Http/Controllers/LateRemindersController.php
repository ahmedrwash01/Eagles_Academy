<?php

declare(strict_types=1);

namespace App\Modules\Billing\Http\Controllers;

use App\Modules\Billing\Actions\RemindLateSubscriptions;
use Illuminate\Http\RedirectResponse;

final class LateRemindersController
{
    public function __invoke(RemindLateSubscriptions $action): RedirectResponse
    {
        $counts = $action->execute();

        return back()->with('status', __('billing::messages.flash.reminded_all', [
            'queued' => $counts['queued'],
            'skipped' => $counts['skipped'],
        ]));
    }
}
