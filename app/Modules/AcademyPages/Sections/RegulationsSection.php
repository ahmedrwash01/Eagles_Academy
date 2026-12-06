<?php

declare(strict_types=1);

namespace App\Modules\AcademyPages\Sections;

final class RegulationsSection extends AbstractArticleSection
{
    public function key(): string
    {
        return 'regulations';
    }

    public function group(): string
    {
        return 'footer';
    }

    public function order(): int
    {
        return 10;
    }

    public function icon(): string
    {
        return 'book-open';
    }
}
