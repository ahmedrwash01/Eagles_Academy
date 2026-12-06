<?php

declare(strict_types=1);

namespace App\Modules\AcademyPages\Http\Controllers;

use App\Modules\AcademyPages\Actions\DeleteItem;
use App\Modules\AcademyPages\Actions\SaveItem;
use App\Modules\AcademyPages\Http\Requests\SaveItemRequest;
use App\Modules\AcademyPages\Models\AcademyItem;
use App\Modules\AcademyPages\Models\AcademySection;
use App\Modules\AcademyPages\Services\SectionRegistry;
use App\Modules\Access\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

final class ItemController
{
    public function create(AcademySection $section, SectionRegistry $registry): View
    {
        $definition = $registry->find($section->key);
        abort_if($definition === null || $definition->itemSchema() === null, 404);

        return view('academy-pages::item-form', [
            'section' => $section,
            'definition' => $definition,
            'schema' => $definition->itemSchema(),
            'item' => null,
        ]);
    }

    public function store(
        SaveItemRequest $request,
        AcademySection $section,
        SectionRegistry $registry,
        SaveItem $action,
    ): RedirectResponse {
        /** @var User $user */
        $user = $request->user();
        $action->handle($section, null, $request->payload($registry), $request->file('image'), false, $user->id);

        return redirect()
            ->route('academy-pages.index', ['section' => $section->key])
            ->with('status', __('academy-pages::messages.flash.item_saved'));
    }

    public function edit(AcademySection $section, AcademyItem $item, SectionRegistry $registry): View
    {
        $definition = $registry->find($section->key);
        abort_if($definition === null || $definition->itemSchema() === null, 404);

        return view('academy-pages::item-form', [
            'section' => $section,
            'definition' => $definition,
            'schema' => $definition->itemSchema(),
            'item' => $item,
        ]);
    }

    public function update(
        SaveItemRequest $request,
        AcademySection $section,
        AcademyItem $item,
        SectionRegistry $registry,
        SaveItem $action,
    ): RedirectResponse {
        /** @var User $user */
        $user = $request->user();
        $action->handle(
            $section,
            $item,
            $request->payload($registry),
            $request->file('image'),
            $request->boolean('remove_image'),
            $user->id,
        );

        return redirect()
            ->route('academy-pages.index', ['section' => $section->key])
            ->with('status', __('academy-pages::messages.flash.item_saved'));
    }

    public function destroy(Request $request, AcademySection $section, AcademyItem $item, DeleteItem $action): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $action->handle($item, $user->id);

        return redirect()
            ->route('academy-pages.index', ['section' => $section->key])
            ->with('status', __('academy-pages::messages.flash.item_deleted'));
    }
}
