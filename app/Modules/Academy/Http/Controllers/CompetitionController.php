<?php

declare(strict_types=1);

namespace App\Modules\Academy\Http\Controllers;

use App\Modules\Academy\Actions\CreateCompetition;
use App\Modules\Academy\Http\Requests\StoreCompetitionRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

final class CompetitionController
{
    public function store(StoreCompetitionRequest $request, CreateCompetition $action): JsonResponse|RedirectResponse
    {
        $competition = $action->execute(
            (string) $request->validated('name_ar'),
            (string) $request->validated('name_en'),
        );

        if ($request->expectsJson()) {
            return response()->json([
                'id' => $competition->id,
                'name' => $competition->name,
                'name_ar' => $competition->name_ar,
                'name_en' => $competition->name_en,
            ], 201);
        }

        return $this->redirectBackWithSelected($request, $competition->id);
    }

    private function redirectBackWithSelected(Request $request, int $competitionId): RedirectResponse
    {
        return back()
            ->with('created_competition_id', $competitionId)
            ->with('toast_success', __('academy::messages.competitions.created'));
    }
}
