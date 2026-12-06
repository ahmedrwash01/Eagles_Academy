<?php

declare(strict_types=1);

namespace App\Modules\Shared\Http\Controllers;

use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;

final class DesignSystemController
{
    public function __invoke(Request $request): View
    {
        abort_unless(app()->environment('local'), 404);

        $paginator = new LengthAwarePaginator(
            items: [],
            total: 221,
            perPage: 10,
            currentPage: max(1, $request->integer('page', 1)),
            options: ['path' => $request->url()],
        );

        return view('shared::design-system', [
            'paginator' => $paginator,
        ]);
    }
}
