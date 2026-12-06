<?php

declare(strict_types=1);

namespace App\Modules\AcademyPages\Database\Seeders;

use App\Modules\AcademyPages\Models\AcademySection;
use App\Modules\AcademyPages\Services\SectionRegistry;
use Illuminate\Database\Seeder;

final class AcademySectionSeeder extends Seeder
{
    public function run(SectionRegistry $registry): void
    {
        foreach ($registry->all() as $definition) {
            AcademySection::query()->firstOrCreate(
                ['key' => $definition->key()],
                [
                    'title_ar' => __('academy-pages::messages.sections.'.$definition->key(), [], 'ar'),
                    'title_en' => __('academy-pages::messages.sections.'.$definition->key(), [], 'en'),
                    'is_visible' => true,
                ],
            );
        }
    }
}
