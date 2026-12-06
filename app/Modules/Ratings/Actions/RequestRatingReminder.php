<?php

declare(strict_types=1);

namespace App\Modules\Ratings\Actions;

use App\Modules\Coaches\Models\Coach;
use App\Modules\Ratings\Events\RatingReminderRequested;
use App\Modules\Ratings\Exceptions\ReminderCooldownException;
use App\Modules\Ratings\Models\RatingReminder;
use Carbon\CarbonImmutable;

final class RequestRatingReminder
{
    public function execute(Coach $coach, CarbonImmutable $period): RatingReminder
    {
        $periodDate = $period->startOfMonth()->toDateString();

        $existing = RatingReminder::query()
            ->where('coach_id', $coach->id)
            ->whereDate('period', $periodDate)
            ->first();

        if ($existing !== null && $existing->last_reminded_at->gt(now()->subHours(24))) {
            throw ReminderCooldownException::withinCooldown();
        }

        $reminder = RatingReminder::query()->updateOrCreate(
            ['coach_id' => $coach->id, 'period' => $periodDate],
            ['last_reminded_at' => now()],
        );

        RatingReminderRequested::dispatch($coach->id, $periodDate);

        return $reminder;
    }
}
