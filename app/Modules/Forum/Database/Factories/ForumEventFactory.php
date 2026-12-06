<?php

declare(strict_types=1);

namespace App\Modules\Forum\Database\Factories;

use App\Modules\Academy\Models\Branch;
use App\Modules\Access\Models\User;
use App\Modules\Forum\Enums\EventStatus;
use App\Modules\Forum\Models\ForumEvent;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<ForumEvent> */
final class ForumEventFactory extends Factory
{
    protected $model = ForumEvent::class;

    public function definition(): array
    {
        $startsAt = now()->addDays(7)->setTime(17, 0);

        return [
            'branch_id' => Branch::factory(),
            'title_ar' => 'ملتقى '.$this->faker->unique()->numberBetween(1, 9999),
            'title_en' => null,
            'description_ar' => $this->faker->paragraph(),
            'description_en' => null,
            'location_ar' => 'القاعة الرئيسية بالأكاديمية',
            'location_en' => null,
            'starts_at' => $startsAt,
            'ends_at' => $startsAt->copy()->addHours(2),
            'cover_image_path' => null,
            'status' => EventStatus::Published,
            'notify_on_publish' => false,
            'notified_at' => null,
            'created_by' => User::factory(),
        ];
    }

    public function draft(): static
    {
        return $this->state(['status' => EventStatus::Draft]);
    }
}
