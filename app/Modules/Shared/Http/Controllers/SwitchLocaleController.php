<?php

declare(strict_types=1);

namespace App\Modules\Shared\Http\Controllers;

use App\Modules\Shared\Http\Requests\SwitchLocaleRequest;
use Illuminate\Http\RedirectResponse;

final class SwitchLocaleController
{
    public function __invoke(SwitchLocaleRequest $request): RedirectResponse
    {
        $request->session()->put('locale', $request->validated('locale'));

        return back();
    }
}
