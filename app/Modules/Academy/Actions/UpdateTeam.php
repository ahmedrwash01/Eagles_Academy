<?php

declare(strict_types=1);

namespace App\Modules\Academy\Actions;

use App\Modules\Academy\DTOs\TeamData;
use App\Modules\Academy\Models\Team;
use App\Modules\Academy\Support\TeamNameGenerator;
use App\Modules\Training\Enums\SessionType;
use App\Modules\Training\Models\TrainingSession;
use Illuminate\Support\Facades\DB;

final class UpdateTeam
{
    public function execute(Team $team, TeamData $data): Team
    {
        return DB::transaction(function () use ($team, $data): Team {
            $names = TeamNameGenerator::resolve($data->nameAr, $data->nameEn, $data->birthYear);

            $team->update([
                'coach_id' => $data->coachId,
                'default_pitch_id' => $data->defaultPitchId,
                'name_ar' => $names['name_ar'],
                'name_en' => $names['name_en'],
                'birth_year' => $data->birthYear,
                'age_min' => $data->ageMin,
                'age_max' => $data->ageMax,
            ]);

            $team->competitions()->sync($data->competitionIds);

            if ($team->wasChanged('coach_id') && $data->coachId !== null) {
                TrainingSession::withoutBranchScope()
                    ->where('team_id', $team->id)
                    ->whereNull('cancelled_at')
                    ->where('starts_at', '>=', now())
                    ->where('type', '!=', SessionType::Private->value)
                    ->update(['coach_id' => $data->coachId]);
            }

            return $team->refresh();
        });
    }
}
