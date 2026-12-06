<?php

declare(strict_types=1);

namespace App\Modules\AcademyPages\Sections;

use App\Modules\AcademyPages\Contracts\AcademySectionDefinition;
use App\Modules\AcademyPages\DTOs\FieldDefinition;
use App\Modules\AcademyPages\DTOs\ItemSchema;

final class OurPagesSection implements AcademySectionDefinition
{
    public function key(): string
    {
        return 'our_pages';
    }

    public function group(): string
    {
        return 'sections';
    }

    public function order(): int
    {
        return 120;
    }

    public function type(): string
    {
        return 'collection';
    }

    public function icon(): string
    {
        return 'share-2';
    }

    public function supportsCta(): bool
    {
        return false;
    }

    public function canHide(): bool
    {
        return true;
    }

    public function count(): ?int
    {
        return null;
    }

    public function manageRoute(): ?string
    {
        return null;
    }

    public function itemSchema(): ItemSchema
    {
        return new ItemSchema(
            itemLabelKey: 'academy-pages::messages.item_labels.social_page',
            fields: [
                new FieldDefinition('platform', 'select', translatable: false, required: true, options: [
                    'facebook' => 'academy-pages::messages.platforms.facebook',
                    'instagram' => 'academy-pages::messages.platforms.instagram',
                    'youtube' => 'academy-pages::messages.platforms.youtube',
                    'tiktok' => 'academy-pages::messages.platforms.tiktok',
                    'x' => 'academy-pages::messages.platforms.x',
                    'website' => 'academy-pages::messages.platforms.website',
                ]),
                new FieldDefinition('title', 'text', translatable: true, required: true, rules: ['max:150']),
                new FieldDefinition('url', 'url', translatable: false, required: true, rules: ['url', 'max:255']),
            ],
        );
    }
}
