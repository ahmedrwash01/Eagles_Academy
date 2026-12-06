<?php

declare(strict_types=1);

namespace App\Modules\Training\Database\Factories;

use App\Modules\Academy\Models\Branch;
use App\Modules\Training\Enums\PitchFormat;
use App\Modules\Training\Enums\PitchSurface;
use App\Modules\Training\Models\Pitch;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Pitch>
 */
final class PitchFactory extends Factory
{
    protected $model = Pitch::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $number = fake()->numberBetween(1, 9);

        return [
            'branch_id' => Branch::factory(),
            'name_ar' => "ملعب {$number}",
            'name_en' => "Pitch {$number}",
            'surface' => PitchSurface::ArtificialTurf,
            'size' => PitchFormat::SevenBySeven,
            'is_owned' => true,
            'hourly_rent' => null,
            'has_lighting' => false,
        ];
    }
}
