<?php

declare(strict_types=1);

namespace App\Modules\Banners\Http\Controllers;

use App\Modules\Banners\Actions\MoveBanner;
use App\Modules\Banners\Models\Banner;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

final class BannerOrderController
{
    public function __invoke(Request $request, Banner $banner, MoveBanner $action): RedirectResponse
    {
        $direction = $request->string('direction')->toString() === 'up' ? 'up' : 'down';
        $action->handle($banner, $direction);

        return redirect()->route('banners.index');
    }
}
