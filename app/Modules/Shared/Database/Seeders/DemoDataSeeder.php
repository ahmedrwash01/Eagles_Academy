<?php

declare(strict_types=1);

namespace App\Modules\Shared\Database\Seeders;

use App\Modules\Academy\Models\Branch;
use App\Modules\Access\Models\User;
use App\Modules\Training\Enums\PitchFormat;
use App\Modules\Training\Enums\PitchSurface;
use App\Modules\Training\Models\Pitch;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;
use RuntimeException;

final class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'staging'])) {
            throw new RuntimeException('DemoDataSeeder can only run in local or staging environments.');
        }

        mt_srand(20261128);
        fake()->seed(20261128);

        $this->call(DatabaseSeeder::class);

        $branch = Branch::query()->where('is_active', true)->orderBy('id')->firstOrFail();
        $owner = User::query()->where('is_owner', true)->firstOrFail();

        $pitches = $this->seedPitches($branch);
        $coachesAndTeams = app(DemoCoachesAndTeamsSeeder::class);
        $coaches = $coachesAndTeams->seedCoaches($branch);
        $teams = $coachesAndTeams->seedTeams($branch, $coaches, $pitches);

        app(DemoPlayersSeeder::class)->seed($branch, $teams);
        app(DemoOperationsSeeder::class)->seed($branch, $owner, $coaches, $teams, $pitches);
    }

    /**
     * @return Collection<int, Pitch>
     */
    private function seedPitches(Branch $branch): Collection
    {
        $specs = [
            ['الملعب الرئيسي ١', 'Main Pitch 1', PitchSurface::ArtificialTurf, PitchFormat::SevenBySeven, true, null, true],
            ['ملعب الأكاديمية ٢', 'Academy Pitch 2', PitchSurface::ArtificialTurf, PitchFormat::SevenBySeven, false, '450.00', true],
            ['ملعب البراعم ٣', 'Junior Pitch 3', PitchSurface::ArtificialTurf, PitchFormat::FiveByFive, false, '300.00', false],
        ];

        return collect($specs)->map(fn (array $spec): Pitch => Pitch::withoutBranchScope()->updateOrCreate(
            ['branch_id' => $branch->id, 'name_en' => $spec[1]],
            [
                'name_ar' => $spec[0],
                'surface' => $spec[2],
                'size' => $spec[3],
                'is_owned' => $spec[4],
                'hourly_rent' => $spec[5],
                'has_lighting' => $spec[6],
            ],
        ));
    }
}
