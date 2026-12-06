<?php

declare(strict_types=1);

namespace App\Modules\AcademyPages\Sections;

final class TermsSection extends AbstractArticleSection
{
    public function key(): string
    {
        return 'terms';
    }

    public function group(): string
    {
        return 'footer';
    }

    public function order(): int
    {
        return 20;
    }

    public function icon(): string
    {
        return 'file-check';
    }
}
