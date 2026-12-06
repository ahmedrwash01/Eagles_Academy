<?php

declare(strict_types=1);

namespace App\Modules\AcademyPages\Sections;

final class GoalkeeperSchoolSection extends AbstractArticleSection
{
    public function key(): string
    {
        return 'goalkeeper_school';
    }

    public function group(): string
    {
        return 'sections';
    }

    public function order(): int
    {
        return 70;
    }

    public function icon(): string
    {
        return 'shield';
    }
}
