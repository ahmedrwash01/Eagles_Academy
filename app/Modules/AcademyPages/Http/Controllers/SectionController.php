<?php

declare(strict_types=1);

namespace App\Modules\AcademyPages\Http\Controllers;

use App\Modules\AcademyPages\Actions\SaveSection;
use App\Modules\AcademyPages\Http\Requests\SaveSectionRequest;
use App\Modules\AcademyPages\Models\AcademySection;
use App\Modules\AcademyPages\Services\SectionRegistry;
use App\Modules\Access\Models\User;
use Illuminate\Http\RedirectResponse;

final class SectionController
{
    public function update(
        SaveSectionRequest $request,
        AcademySection $section,
        SectionRegistry $registry,
        SaveSection $action,
    ): RedirectResponse {
        $definition = $registry->find($section->key);
        abort_if($definition === null, 404);

        /** @var User $user */
        $user = $request->user();
        $action->handle($section, $definition, $request->validated(), $user->id);

        return redirect()
            ->route('academy-pages.index', ['section' => $section->key])
            ->with('status', __('academy-pages::messages.flash.section_saved'));
    }
}
