<?php

declare(strict_types=1);

namespace App\Modules\Ratings\Http\Controllers;

use App\Modules\Access\Models\User;
use App\Modules\Players\Models\Player;
use App\Modules\Ratings\Actions\PublishPendingRatings;
use App\Modules\Ratings\Actions\PublishRating;
use App\Modules\Ratings\Actions\SaveRating;
use App\Modules\Ratings\Http\Requests\SaveRatingRequest;
use App\Modules\Ratings\Models\Rating;
use App\Modules\Ratings\Models\RatingCriterion;
use App\Modules\Ratings\Support\RatingPeriod;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

final class RatingController
{
    public function edit(Request $request, Player $player): View
    {
        $period = RatingPeriod::parse(is_string($request->query('period')) ? $request->query('period') : null);
        $criteria = RatingCriterion::query()->active()->orderBy('sort_order')->get();

        $rating = Rating::query()
            ->with('scores')
            ->where('player_id', $player->id)
            ->whereDate('period', $period->toDateString())
            ->first();

        $existingScores = $rating !== null
            ? $rating->scores->pluck('score', 'criterion_id')->all()
            : [];

        return view('ratings::edit', [
            'player' => $player->load('team:id,name_ar,name_en,coach_id', 'team.coach:id,name'),
            'period' => $period,
            'criteria' => $criteria,
            'rating' => $rating,
            'existingScores' => $existingScores,
        ]);
    }

    public function update(SaveRatingRequest $request, Player $player, SaveRating $action): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $period = RatingPeriod::parse((string) $request->validated('period'));

        $scores = [];
        foreach ((array) $request->validated('scores') as $criterionId => $score) {
            $scores[(int) $criterionId] = (int) $score;
        }

        $action->execute(
            player: $player,
            period: $period,
            scoresByCriterionId: $scores,
            note: $request->filled('note') ? trim((string) $request->validated('note')) : null,
            updatedByUserId: $user->id,
        );

        return redirect()
            ->route('attendance.index', ['month' => $period->format('Y-m')])
            ->with('toast_success', __('ratings::messages.saved_toast'));
    }

    public function publish(Rating $rating, PublishRating $action): RedirectResponse
    {
        $action->execute($rating);

        return back()->with('toast_success', __('ratings::messages.published_toast'));
    }

    public function publishAll(Request $request, PublishPendingRatings $action): RedirectResponse
    {
        $period = RatingPeriod::parse(is_string($request->input('period')) ? $request->input('period') : null);
        $action->execute($period);

        return back()->with('toast_success', __('ratings::messages.published_all_toast'));
    }
}
