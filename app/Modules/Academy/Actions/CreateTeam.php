<?php

declare(strict_types=1);

namespace App\Modules\Academy\Actions;

use App\Modules\Academy\DTOs\TeamData;
use App\Modules\Academy\Models\Team;
use App\Modules\Academy\Services\CurrentBranch;
use App\Modules\Academy\Support\TeamNameGenerator;
use Illuminate\Support\Facades\DB;

final class CreateTeam
{
    public function __construct(private readonly CurrentBranch $currentBranch) {}

    public function execute(TeamData $data): Team
    {
        return DB::transaction(function () use ($data): Team {
            $names = TeamNameGenerator::resolve($data->nameAr, $data->nameEn, $data->birthYear);

            $team = Team::query()->create([
                'branch_id' => $this->currentBranch->id(),
                'coach_id' => $data->coachId,
                'default_pitch_id' => $data->defaultPitchId,
                'name_ar' => $names['name_ar'],
                'name_en' => $names['name_en'],
                'birth_year' => $data->birthYear,
                'age_min' => $data->ageMin,
                'age_max' => $data->ageMax,
            ]);

            $team->competitions()->sync($data->competitionIds);

            return $team->refresh();
        });
    }
}
