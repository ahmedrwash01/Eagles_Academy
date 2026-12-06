<?php

declare(strict_types=1);

namespace App\Modules\AcademyPages\Http\Controllers;

use App\Modules\AcademyPages\Actions\SetSectionVisibility;
use App\Modules\AcademyPages\Models\AcademySection;
use App\Modules\AcademyPages\Services\SectionRegistry;
use App\Modules\Access\Models\User;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

final class SectionVisibilityController
{
    public function __invoke(
        Request $request,
        AcademySection $section,
        SectionRegistry $registry,
        SetSectionVisibility $action,
    ): RedirectResponse {
        $definition = $registry->find($section->key);
        abort_if($definition === null, 404);

        /** @var User $user */
        $user = $request->user();

        try {
            $action->handle($section, $definition, $request->boolean('visible'), $user->id);
        } catch (DomainException $e) {
            return redirect()
                ->route('academy-pages.index', ['section' => $section->key])
                ->with('error', $e->getMessage());
        }

        return redirect()
            ->route('academy-pages.index', ['section' => $section->key])
            ->with('status', __('academy-pages::messages.flash.visibility_updated'));
    }
}
