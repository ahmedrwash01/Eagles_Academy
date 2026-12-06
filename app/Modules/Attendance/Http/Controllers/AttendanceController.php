<?php

declare(strict_types=1);

namespace App\Modules\Attendance\Http\Controllers;

use App\Modules\Access\Models\User;
use App\Modules\Attendance\Actions\SaveAttendance;
use App\Modules\Attendance\Exceptions\AttendanceNotRecordable;
use App\Modules\Attendance\Exceptions\StaleAttendanceSheet;
use App\Modules\Attendance\Http\Requests\SaveAttendanceRequest;
use Illuminate\Http\RedirectResponse;

final class AttendanceController
{
    public function store(SaveAttendanceRequest $request, SaveAttendance $action): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $input = $request->toInput($user->id);

        try {
            $action->execute($input);
        } catch (AttendanceNotRecordable|StaleAttendanceSheet $exception) {
            return back()->with('toast_error', $exception->getMessage());
        }

        return back()->with('toast_success', __('attendance::messages.saved_toast'));
    }
}
