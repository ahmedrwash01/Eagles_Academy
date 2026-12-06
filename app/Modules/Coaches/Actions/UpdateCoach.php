<?php

declare(strict_types=1);

namespace App\Modules\Coaches\Actions;

use App\Modules\Coaches\DTOs\CoachData;
use App\Modules\Coaches\Models\Coach;
use App\Modules\Players\Support\PhoneNumber;
use Illuminate\Support\Facades\DB;

final class UpdateCoach
{
    public function execute(Coach $coach, CoachData $data): Coach
    {
        return DB::transaction(function () use ($coach, $data): Coach {
            $coach->update([
                'name' => $data->name,
                'phone' => PhoneNumber::normalise($data->phone),
                'title_ar' => $data->titleAr,
                'title_en' => $data->titleEn,
                'is_on_leave' => $data->isOnLeave,
                'trains_goalkeepers' => $data->trainsGoalkeepers,
            ]);

            if ($coach->user !== null) {
                $coach->user->update([
                    'name' => $data->name,
                    'job_title' => $data->titleEn,
                ]);
            }

            return $coach->refresh();
        });
    }
}
