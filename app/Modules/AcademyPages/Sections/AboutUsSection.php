<?php

declare(strict_types=1);

namespace App\Modules\AcademyPages\Sections;

final class AboutUsSection extends AbstractArticleSection
{
    public function key(): string
    {
        return 'about_us';
    }

    public function group(): string
    {
        return 'sections';
    }

    public function order(): int
    {
        return 10;
    }

    public function icon(): string
    {
        return 'info';
    }
}
