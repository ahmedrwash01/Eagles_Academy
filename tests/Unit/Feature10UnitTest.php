<?php

declare(strict_types=1);

use App\Modules\Access\Enums\PermissionTemplate;

it('maps permission templates to expected page counts', function (): void {
    expect(PermissionTemplate::Reception->pages())->toHaveCount(7)
        ->and(PermissionTemplate::Accountant->pages())->toHaveCount(4)
        ->and(PermissionTemplate::ContentManager->pages())->toHaveCount(4)
        ->and(PermissionTemplate::Coach->pages())->toHaveCount(3);
});
