<?php

declare(strict_types=1);

namespace App\Modules\AcademyPages\Sections;

final class PrivacyPolicySection extends AbstractArticleSection
{
    public function key(): string
    {
        return 'privacy_policy';
    }

    public function group(): string
    {
        return 'footer';
    }

    public function order(): int
    {
        return 40;
    }

    public function icon(): string
    {
        return 'shield-check';
    }
}
