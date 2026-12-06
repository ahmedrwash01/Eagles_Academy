<?php

declare(strict_types=1);

namespace App\Modules\Lineup\Http\Controllers;

use App\Modules\Lineup\Models\LineupFormation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

final class FormationController
{
    public function store(Request $request): RedirectResponse
    {
        $pattern = trim((string) $request->input('pattern', ''));

        if (preg_match('/^[1-9](?:-[1-9]){1,4}$/', $pattern) !== 1) {
            $message = __('lineup::messages.formation_bad_format');

            return back()->withInput()->withErrors(['pattern' => $message])->with('error', $message);
        }

        $parts = array_map('intval', explode('-', $pattern));
        $sum = array_sum($parts);

        if ($sum !== 10) {
            $message = __('lineup::messages.formation_wrong_sum', ['sum' => $sum]);

            return back()->withInput()->withErrors(['pattern' => $message])->with('error', $message);
        }

        if (LineupFormation::query()->where('name', $pattern)->exists()) {
            $message = __('lineup::messages.formation_exists', ['name' => $pattern]);

            return back()->withInput()->withErrors(['pattern' => $message])->with('error', $message);
        }

        $nextOrder = ((int) LineupFormation::query()->max('sort_order')) + 1;

        LineupFormation::query()->create([
            'name' => $pattern,
            'line_counts' => array_merge([1], $parts),
            'is_active' => true,
            'sort_order' => $nextOrder,
        ]);

        return back()->with('success', __('lineup::messages.formation_added'));
    }

    public function destroy(LineupFormation $formation): RedirectResponse
    {
        if (LineupFormation::query()->where('is_active', true)->count() <= 1) {
            return back()->with('error', __('lineup::messages.formation_last'));
        }

        $formation->delete();

        return back()->with('success', __('lineup::messages.formation_deleted'));
    }
}
