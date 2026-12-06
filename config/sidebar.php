<?php

declare(strict_types=1);

use App\Modules\Access\Enums\MenuGroup;
use App\Modules\Access\Enums\PageKey;

return [
    'groups' => [
        MenuGroup::Management->value => [
            'label' => MenuGroup::Management->labelKey(),
            'items' => [
                PageKey::Home,
                PageKey::Players,
                PageKey::Coaches,
            ],
        ],
        MenuGroup::Training->value => [
            'label' => MenuGroup::Training->labelKey(),
            'items' => [
                PageKey::Schedule,
                PageKey::PrivateBookings,
                PageKey::Attendance,
                PageKey::Lineup,
            ],
        ],
        MenuGroup::Finance->value => [
            'label' => MenuGroup::Finance->labelKey(),
            'items' => [
                PageKey::Subscriptions,
                PageKey::Pos,
                PageKey::Finance,
            ],
        ],
        MenuGroup::App->value => [
            'label' => MenuGroup::App->labelKey(),
            'items' => [
                PageKey::Content,
                PageKey::AcademyPages,
                PageKey::Banners,
                PageKey::Notifications,
            ],
        ],
        MenuGroup::System->value => [
            'label' => MenuGroup::System->labelKey(),
            'items' => [
                PageKey::Users,
                PageKey::Settings,
            ],
        ],
    ],
];
