<?php

declare(strict_types=1);

namespace App\Modules\AcademyPages\Sections;

final class VisionMissionSection extends AbstractArticleSection
{
    public function key(): string
    {
        return 'vision_mission';
    }

    public function group(): string
    {
        return 'sections';
    }

    public function order(): int
    {
        return 20;
    }

    public function icon(): string
    {
        return 'target';
    }
}
