<?php

declare(strict_types=1);

namespace App\Modules\Shared\Database\Seeders;

use App\Modules\Academy\Models\Branch;
use App\Modules\Access\Models\User;
use App\Modules\Players\Enums\PlayerStatus;
use App\Modules\Players\Models\Player;
use App\Modules\Ratings\Models\Rating;
use App\Modules\Ratings\Models\RatingCriterion;
use App\Modules\Ratings\Models\RatingScore;
use App\Modules\Shared\Enums\RecordedVia;
use Illuminate\Support\Collection;

final class DemoRatingsSeeder
{
    /** @var list<string> */
    private array $notes = [
        'التزام ممتاز وتطور ملحوظ في التمرير.',
        'أداء بدني قوي ويحتاج إلى تركيز أكبر في الإنهاء.',
        'انضباط عالٍ في التدريبات الجماعية.',
        'تحسن واضح في الرؤية والتحرك بدون كرة.',
    ];

    public function seed(Branch $branch, User $owner): void
    {
        if (Rating::withoutBranchScope()->where('branch_id', $branch->id)->exists()) {
            return;
        }

        $criteria = RatingCriterion::query()->active()->orderBy('sort_order')->get();
        if ($criteria->isEmpty()) {
            return;
        }

        $players = Player::withoutBranchScope()
            ->with('team:id,coach_id')
            ->where('branch_id', $branch->id)
            ->whereNotNull('team_id')
            ->where('status', PlayerStatus::Active)
            ->orderBy('id')
            ->get();

        $currentPeriod = now()->startOfMonth();
        $previousPeriod = $currentPeriod->copy()->subMonth();
        $ratedLimit = (int) ceil($players->count() * 0.93);

        foreach ($players->values() as $idx => $player) {
            $this->createRating($branch, $owner, $player, $criteria, $previousPeriod->toDateString(), $idx, true);

            if ($idx < $ratedLimit) {
                $isDraft = $idx % 12 === 0;
                $this->createRating($branch, $owner, $player, $criteria, $currentPeriod->toDateString(), $idx + 1, ! $isDraft);
            }
        }
    }

    /**
     * @param  Collection<int, RatingCriterion>  $criteria
     */
    private function createRating(
        Branch $branch,
        User $owner,
        Player $player,
        $criteria,
        string $period,
        int $seed,
        bool $published,
    ): void {
        $scores = [];
        foreach ($criteria as $cIdx => $criterion) {
            $scores[$criterion->id] = 6 + (($seed + $cIdx) % 5);
        }

        $avg = round(array_sum($scores) / count($scores), 1);

        $rating = Rating::withoutBranchScope()->create([
            'branch_id' => $branch->id,
            'player_id' => $player->id,
            'coach_id' => $player->team?->coach_id,
            'period' => $period,
            'average' => number_format($avg, 1, '.', ''),
            'note' => $this->notes[$seed % count($this->notes)],
            'recorded_via' => $seed % 3 === 0 ? RecordedVia::Dashboard : RecordedVia::CoachApp,
            'updated_by' => $owner->id,
            'published_at' => $published ? now()->subDays(2) : null,
        ]);

        foreach ($scores as $criterionId => $score) {
            RatingScore::query()->create([
                'rating_id' => $rating->id,
                'criterion_id' => $criterionId,
                'score' => $score,
            ]);
        }
    }
}
