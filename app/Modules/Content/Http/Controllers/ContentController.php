<?php

declare(strict_types=1);

namespace App\Modules\Content\Http\Controllers;

use App\Modules\Content\Services\ContentTabRegistry;
use Illuminate\Http\RedirectResponse;

final class ContentController
{
    public function __invoke(ContentTabRegistry $tabs): RedirectResponse
    {
        $first = $tabs->first();

        return redirect()->route($first !== null ? $first->routeName() : 'content.news.index');
    }
}
