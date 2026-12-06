<?php

declare(strict_types=1);

namespace App\Modules\Shared\Database\Seeders;

use App\Modules\Academy\Models\Branch;
use App\Modules\Academy\Models\Competition;
use App\Modules\Academy\Models\Team;
use App\Modules\Access\Models\User;
use App\Modules\Coaches\Models\Coach;
use App\Modules\Training\Models\Pitch;
use Illuminate\Support\Collection;

final class DemoCoachesAndTeamsSeeder
{
    /**
     * @return Collection<int, Coach>
     */
    public function seedCoaches(Branch $branch): Collection
    {
        $specs = [
            ['كابتن طارق سليمان', 'المدير الفني', 'Technical director', '01010000001', true, false],
            ['كابتن أحمد فتحي', 'مدرب فئات سنية', 'Age-group coach', '01020000002', true, false],
            ['كابتن عصام الحضري', 'مدرب حراس مرمى', 'Goalkeeper coach', '01030000003', true, false],
            ['كابتن وليد صلاح', 'مدرب البراعم', 'Junior age groups coach', '01040000004', true, false],
            ['كابتن محمد شوقي', 'مدرب فئات سنية', 'Age-group coach', '01050000005', true, false],
            ['كابتن حسام غالي', 'معد بدني', 'Fitness coach', '01060000006', false, true],
        ];

        $coaches = collect();
        foreach ($specs as $idx => [$name, $titleAr, $titleEn, $phone, $withUser, $onLeave]) {
            $userId = null;
            if ($withUser) {
                $user = User::query()->updateOrCreate(
                    ['username' => 'coach.'.($idx + 1)],
                    [
                        'branch_id' => $branch->id,
                        'name' => $name,
                        'password' => 'coach-demo-pass',
                        'job_title' => $titleEn,
                        'is_owner' => false,
                        'is_active' => true,
                    ],
                );
                $userId = $user->id;
            }

            $coaches->push(Coach::withoutBranchScope()->updateOrCreate(
                ['branch_id' => $branch->id, 'phone' => $phone],
                [
                    'user_id' => $userId,
                    'name' => $name,
                    'title_ar' => $titleAr,
                    'title_en' => $titleEn,
                    'is_on_leave' => $onLeave,
                ],
            ));
        }

        return $coaches;
    }

    /**
     * @param  Collection<int, Coach>  $coaches
     * @param  Collection<int, Pitch>  $pitches
     * @return Collection<int, Team>
     */
    public function seedTeams(Branch $branch, Collection $coaches, Collection $pitches): Collection
    {
        $competitions = collect([
            ['دوري القطاعات', 'Area League'],
            ['كأس العبور', 'Obour Cup'],
            ['دوري منطقة القاهرة', 'Cairo Area League'],
        ])->map(fn (array $c): Competition => Competition::query()->firstOrCreate(
            ['name_en' => $c[1]],
            ['name_ar' => $c[0]],
        ));

        $specs = [
            ['مواليد 2011', 'Born 2011', 1, 2011, 14, 15, 0, [0, 2]],
            ['مواليد 2012', 'Born 2012', 1, 2012, 13, 14, 0, [0, 1]],
            ['مواليد 2013', 'Born 2013', 4, 2013, 12, 13, 1, [2]],
            ['مواليد 2015', 'Born 2015', 0, 2015, 10, 11, 1, [0, 1]],
            ['مواليد 2016', 'Born 2016', 0, 2016, 9, 10, 1, [1]],
            ['مواليد 2017', 'Born 2017', 4, 2017, 8, 9, 2 % $pitches->count(), [1]],
            ['براعم 2019–2022', 'Juniors 2019–2022', 3, 2020, 4, 7, 2 % $pitches->count(), []],
            ['حراس المرمى', 'Goalkeepers', 2, null, 9, 17, 0, [0]],
        ];

        return collect($specs)->map(function (array $spec) use ($branch, $coaches, $pitches, $competitions): Team {
            $team = Team::withoutBranchScope()->updateOrCreate(
                ['branch_id' => $branch->id, 'name_en' => $spec[1]],
                [
                    'coach_id' => $coaches[$spec[2]]->id,
                    'default_pitch_id' => $pitches[$spec[6]]->id,
                    'name_ar' => $spec[0],
                    'birth_year' => $spec[3],
                    'age_min' => $spec[4],
                    'age_max' => $spec[5],
                ],
            );

            $team->competitions()->sync(
                collect($spec[7])->map(fn (int $idx): int => $competitions[$idx]->id)->all(),
            );

            return $team;
        });
    }
}
