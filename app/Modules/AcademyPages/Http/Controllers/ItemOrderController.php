<?php

declare(strict_types=1);

namespace App\Modules\AcademyPages\Http\Controllers;

use App\Modules\AcademyPages\Actions\MoveItem;
use App\Modules\AcademyPages\Models\AcademyItem;
use App\Modules\AcademyPages\Models\AcademySection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

final class ItemOrderController
{
    public function __invoke(Request $request, AcademySection $section, AcademyItem $item, MoveItem $action): RedirectResponse
    {
        $direction = $request->string('direction')->toString() === 'up' ? 'up' : 'down';
        $action->handle($item, $direction);

        return redirect()->route('academy-pages.index', ['section' => $section->key]);
    }
}
