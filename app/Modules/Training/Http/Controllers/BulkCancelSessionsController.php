<?php

declare(strict_types=1);

namespace App\Modules\Training\Http\Controllers;

use App\Modules\Access\Models\User;
use App\Modules\Training\Actions\BulkCancelSessions;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

final class BulkCancelSessionsController
{
    public function __invoke(Request $request, BulkCancelSessions $action): RedirectResponse
    {
        $data = $request->validate([
            'from' => ['required', 'date'],
            'to' => ['required', 'date', 'after_or_equal:from'],
            'pitch_id' => ['nullable', 'integer', 'exists:pitches,id'],
        ]);

        /** @var User $actor */
        $actor = $request->user();
        $count = $action->execute(
            from: CarbonImmutable::parse((string) $data['from']),
            to: CarbonImmutable::parse((string) $data['to']),
            cancelledByUserId: $actor->id,
            pitchId: isset($data['pitch_id']) ? (int) $data['pitch_id'] : null,
        );

        return redirect()->route('schedule.index')
            ->with('status', __('training::messages.bulk_cancelled', ['count' => $count]));
    }
}
