<?php

declare(strict_types=1);

namespace App\Modules\AcademyPages\Sections;

final class ClothingPolicySection extends AbstractArticleSection
{
    public function key(): string
    {
        return 'clothing_policy';
    }

    public function group(): string
    {
        return 'footer';
    }

    public function order(): int
    {
        return 30;
    }

    public function icon(): string
    {
        return 'shirt';
    }
}
