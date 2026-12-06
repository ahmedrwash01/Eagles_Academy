<?php

declare(strict_types=1);

namespace App\Modules\Content\Database\Factories;

use App\Modules\Access\Models\User;
use App\Modules\Content\Enums\NewsCategory;
use App\Modules\Content\Enums\NewsStatus;
use App\Modules\Content\Models\NewsPost;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<NewsPost> */
final class NewsPostFactory extends Factory
{
    protected $model = NewsPost::class;

    public function definition(): array
    {
        return [
            'title_ar' => 'خبر تجريبي '.$this->faker->unique()->numberBetween(1, 9999),
            'title_en' => null,
            'body_ar' => $this->faker->paragraph(),
            'body_en' => null,
            'category' => NewsCategory::Academy,
            'image_path' => null,
            'status' => NewsStatus::Draft,
            'published_at' => null,
            'notify_on_publish' => false,
            'notified_at' => null,
            'views_count' => 0,
            'author_id' => User::factory(),
        ];
    }

    public function published(): static
    {
        return $this->state([
            'status' => NewsStatus::Published,
            'published_at' => now()->subDay(),
        ]);
    }

    public function scheduled(): static
    {
        return $this->state([
            'status' => NewsStatus::Scheduled,
            'published_at' => now()->addDay(),
        ]);
    }
}
