<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Academy;

use App\Modules\Access\Models\User;
use App\Modules\Banners\Enums\BannerAudience;
use App\Modules\Banners\Enums\BannerTarget;
use App\Modules\Banners\Models\Banner;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

final class BannerApiController
{
    public function index(Request $request): JsonResponse
    {
        $today = now('Africa/Cairo')->toDateString();
        $actor = $request->user('sanctum');

        $allowedAudiences = $actor instanceof User
            ? [BannerAudience::All->value, BannerAudience::Coaches->value]
            : [BannerAudience::All->value, BannerAudience::ParentsPlayers->value];

        $banners = Banner::query()
            ->where('is_visible', true)
            ->whereDate('starts_on', '<=', $today)
            ->whereDate('ends_on', '>=', $today)
            ->whereIn('audience', $allowedAudiences)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        if ($banners->isNotEmpty()) {
            Banner::query()
                ->whereIn('id', $banners->pluck('id')->all())
                ->increment('views_count');
        }

        $data = $banners->map(static function (Banner $banner): array {
            $link = null;
            if ($banner->target_type === BannerTarget::Link && filled($banner->target_value)) {
                $link = ['type' => 'url', 'target' => $banner->target_value];
            } elseif ($banner->target_type === BannerTarget::AppScreen && filled($banner->target_value)) {
                $target = str_starts_with($banner->target_value, '/') ? $banner->target_value : '/'.$banner->target_value;
                $link = ['type' => 'route', 'target' => $target];
            } elseif ($banner->target_type === BannerTarget::Trip) {
                $link = ['type' => 'route', 'target' => $banner->target_id ? '/trips/'.$banner->target_id : '/trips'];
            } elseif ($banner->target_type === BannerTarget::News) {
                $link = ['type' => 'route', 'target' => $banner->target_id ? '/news/'.$banner->target_id : '/news'];
            }

            return [
                'id' => (string) $banner->id,
                'title' => $banner->title,
                'subtitle' => $banner->subtitle,
                'image' => $banner->image_path ? Storage::disk('public')->url($banner->image_path) : null,
                'tag' => $banner->advertiser ?: (app()->getLocale() === 'en' ? 'Academy' : 'الأكاديمية'),
                'link' => $link,
            ];
        })->all();

        return response()->json(['data' => $data]);
    }

    public function click(string $id): JsonResponse
    {
        $banner = Banner::query()->findOrFail((int) $id);
        $banner->increment('clicks_count');

        return response()->json([
            'message' => app()->getLocale() === 'en' ? 'Banner click recorded.' : 'تم تسجيل نقرة البانر.',
        ]);
    }
}
