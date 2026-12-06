<?php

declare(strict_types=1);

namespace App\Modules\Dashboard\Http\Controllers;

use App\Modules\Access\Enums\PageKey;
use Illuminate\Contracts\View\View;

final class PlaceholderPageController
{
    public function __invoke(string $page): View
    {
        $pageKey = PageKey::from($page);

        return view('dashboard::placeholder', [
            'page' => $pageKey,
        ]);
    }
}
