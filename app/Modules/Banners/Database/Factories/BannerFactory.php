<?php

declare(strict_types=1);

namespace App\Modules\Banners\Database\Factories;

use App\Modules\Access\Models\User;
use App\Modules\Banners\Enums\BannerAudience;
use App\Modules\Banners\Enums\BannerTarget;
use App\Modules\Banners\Models\Banner;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Banner> */
final class BannerFactory extends Factory
{
    protected $model = Banner::class;

    public function definition(): array
    {
        return [
            'image_path' => 'banners/demo.png',
            'title_ar' => 'بانر تجريبي '.$this->faker->unique()->numberBetween(1, 9999),
            'title_en' => null,
            'subtitle_ar' => 'وصف قصير للبانر',
            'subtitle_en' => null,
            'target_type' => BannerTarget::None,
            'target_id' => null,
            'target_value' => null,
            'audience' => BannerAudience::All,
            'starts_on' => today()->subDay(),
            'ends_on' => today()->addDays(10),
            'advertiser' => null,
            'ad_value' => null,
            'payment_id' => null,
            'is_visible' => true,
            'sort_order' => 1,
            'views_count' => 0,
            'clicks_count' => 0,
            'created_by' => User::factory(),
            'updated_by' => null,
        ];
    }
}
