<?php

declare(strict_types=1);

namespace App\Modules\Coaches\Actions;

use App\Modules\Academy\Services\CurrentBranch;
use App\Modules\Coaches\DTOs\CoachData;
use App\Modules\Coaches\Models\Coach;
use App\Modules\Players\Support\PhoneNumber;
use Illuminate\Support\Facades\DB;

final class CreateCoach
{
    public function __construct(
        private readonly CreateCoachAccount $createAccount,
        private readonly CurrentBranch $currentBranch,
    ) {}

    /**
     * @return array{coach: Coach, plainPassword: ?string}
     */
    public function execute(CoachData $data): array
    {
        return DB::transaction(function () use ($data): array {
            $coach = Coach::query()->create([
                'branch_id' => $this->currentBranch->id(),
                'name' => $data->name,
                'phone' => PhoneNumber::normalise($data->phone),
                'title_ar' => $data->titleAr,
                'title_en' => $data->titleEn,
                'is_on_leave' => $data->isOnLeave,
                'trains_goalkeepers' => $data->trainsGoalkeepers,
            ]);

            $plainPassword = null;
            if ($data->createAccount && $data->username !== null && trim($data->username) !== '') {
                $plainPassword = $this->createAccount->execute($coach, $data->username, $data->password);
            }

            return ['coach' => $coach->refresh(), 'plainPassword' => $plainPassword];
        });
    }
}
