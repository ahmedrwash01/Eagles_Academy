<?php

declare(strict_types=1);

namespace App\Modules\Ratings\Http\Controllers;

use App\Modules\Coaches\Models\Coach;
use App\Modules\Ratings\Actions\RequestRatingReminder;
use App\Modules\Ratings\Exceptions\ReminderCooldownException;
use App\Modules\Ratings\Support\RatingPeriod;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

final class RatingReminderController
{
    public function __invoke(Request $request, Coach $coach, RequestRatingReminder $action): RedirectResponse
    {
        $period = RatingPeriod::parse(is_string($request->input('period')) ? $request->input('period') : null);

        try {
            $action->execute($coach, $period);
        } catch (ReminderCooldownException $exception) {
            return back()->with('toast_error', $exception->getMessage());
        }

        return back()->with('toast_success', __('ratings::messages.reminder_queued'));
    }
}
