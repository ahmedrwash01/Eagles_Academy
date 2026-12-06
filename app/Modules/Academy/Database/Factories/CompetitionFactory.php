<?php

declare(strict_types=1);

namespace App\Modules\Academy\Database\Factories;

use App\Modules\Academy\Models\Competition;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Competition>
 */
final class CompetitionFactory extends Factory
{
    protected $model = Competition::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name_ar' => 'دوري المناطق',
            'name_en' => 'Area League',
        ];
    }
}
