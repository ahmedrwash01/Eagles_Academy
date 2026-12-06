<?php

declare(strict_types=1);

namespace App\Modules\Banners\Http\Controllers;

use App\Modules\Access\Models\User;
use App\Modules\Banners\Actions\SetBannerVisibility;
use App\Modules\Banners\Models\Banner;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

final class BannerVisibilityController
{
    public function __invoke(Request $request, Banner $banner, SetBannerVisibility $action): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $action->handle($banner, $request->boolean('visible'), $user->id);

        return redirect()->route('banners.index', ['banner' => $banner->id])
            ->with('status', __('banners::messages.flash.visibility_updated'));
    }
}
