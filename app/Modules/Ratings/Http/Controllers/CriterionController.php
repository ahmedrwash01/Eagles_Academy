<?php

declare(strict_types=1);

namespace App\Modules\Ratings\Http\Controllers;

use App\Modules\Ratings\Actions\ArchiveCriterion;
use App\Modules\Ratings\Actions\CreateCriterion;
use App\Modules\Ratings\Actions\UpdateCriterion;
use App\Modules\Ratings\Http\Requests\StoreCriterionRequest;
use App\Modules\Ratings\Models\RatingCriterion;
use Illuminate\Http\RedirectResponse;

final class CriterionController
{
    public function store(StoreCriterionRequest $request, CreateCriterion $action): RedirectResponse
    {
        $action->execute(
            (string) $request->validated('name_ar'),
            (string) $request->validated('name_en'),
            (int) $request->validated('min_score', 1),
            (int) $request->validated('max_score', 10),
        );

        return back()->with('toast_success', __('ratings::messages.criteria.created'));
    }

    public function update(StoreCriterionRequest $request, RatingCriterion $criterion, UpdateCriterion $action): RedirectResponse
    {
        $action->execute(
            $criterion,
            (string) $request->validated('name_ar'),
            (string) $request->validated('name_en'),
        );

        return back()->with('toast_success', __('ratings::messages.criteria.updated'));
    }

    public function archive(RatingCriterion $criterion, ArchiveCriterion $action): RedirectResponse
    {
        $action->execute($criterion);

        return back()->with('toast_success', __('ratings::messages.criteria.archived'));
    }
}
