<?php

declare(strict_types=1);

namespace App\Modules\AcademyPages\Sections;

final class RefundPolicySection extends AbstractArticleSection
{
    public function key(): string
    {
        return 'refund_policy';
    }

    public function group(): string
    {
        return 'footer';
    }

    public function order(): int
    {
        return 50;
    }

    public function icon(): string
    {
        return 'rotate-ccw';
    }
}
