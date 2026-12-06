<?php

declare(strict_types=1);

namespace App\Modules\Banners\Http\Controllers;

use App\Modules\Access\Models\User;
use App\Modules\Banners\Actions\DeleteBanner;
use App\Modules\Banners\Actions\SaveBanner;
use App\Modules\Banners\Enums\AppScreen;
use App\Modules\Banners\Enums\BannerAudience;
use App\Modules\Banners\Enums\BannerTarget;
use App\Modules\Banners\Http\Requests\SaveBannerRequest;
use App\Modules\Banners\Models\Banner;
use App\Modules\Banners\Queries\BannerList;
use App\Modules\Banners\Services\BannerTargetRegistry;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

final class BannerController
{
    public function index(Request $request, BannerList $list, BannerTargetRegistry $registry): View
    {
        /** @var User $user */
        $user = $request->user();
        $branchScope = $user->is_owner ? null : $user->branch_id;
        $state = $request->string('state')->toString() ?: 'all';
        $result = $list->list($state, $branchScope);
        $bannerId = $request->integer('banner');
        $selected = $bannerId > 0 ? Banner::query()->with('payment')->find($bannerId) : null;
        if ($selected !== null) {
            abort_unless($selected->canBeManagedBy($user), 403);
        }

        return view('banners::index', [
            'banners' => $result['items'],
            'counts' => $result['counts'],
            'stateFilter' => $state,
            'selected' => $selected,
            'creating' => $selected === null && $request->boolean('new'),
            'targets' => BannerTarget::cases(),
            'audiences' => BannerAudience::cases(),
            'screens' => AppScreen::cases(),
            'targetOptions' => $registry->allOptions(),
        ]);
    }

    public function store(SaveBannerRequest $request, SaveBanner $action): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $branchId = $user->is_owner ? ($request->filled('branch_id') ? $request->integer('branch_id') : null) : $user->branch_id;
        $banner = $action->handle(null, $request->toDto(), $user->id, $branchId);

        return redirect()->route('banners.index', ['banner' => $banner->id])
            ->with('status', __('banners::messages.flash.saved'));
    }

    public function update(SaveBannerRequest $request, Banner $banner, SaveBanner $action): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($banner->canBeManagedBy($user), 403);
        $updated = $action->handle($banner, $request->toDto(), $user->id);

        return redirect()->route('banners.index', ['banner' => $updated->id])
            ->with('status', __('banners::messages.flash.saved'));
    }

    public function destroy(Request $request, Banner $banner, DeleteBanner $action): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($banner->canBeManagedBy($user), 403);
        $action->handle($banner);

        return redirect()->route('banners.index')
            ->with('status', __('banners::messages.flash.deleted'));
    }
}
