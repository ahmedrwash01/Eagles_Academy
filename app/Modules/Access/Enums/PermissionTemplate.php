<?php

declare(strict_types=1);

namespace App\Modules\Access\Enums;

enum PermissionTemplate: string
{
    case Reception = 'reception';
    case Accountant = 'accountant';
    case ContentManager = 'content_manager';
    case Coach = 'coach';

    /** @return list<PageKey> */
    public function pages(): array
    {
        return match ($this) {
            self::Reception => [
                PageKey::Home,
                PageKey::Players,
                PageKey::Schedule,
                PageKey::PrivateBookings,
                PageKey::Subscriptions,
                PageKey::Pos,
                PageKey::Content,
            ],
            self::Accountant => [
                PageKey::Home,
                PageKey::Subscriptions,
                PageKey::Pos,
                PageKey::Finance,
            ],
            self::ContentManager => [
                PageKey::Home,
                PageKey::Content,
                PageKey::AcademyPages,
                PageKey::Banners,
            ],
            self::Coach => [
                PageKey::Schedule,
                PageKey::Attendance,
                PageKey::Lineup,
            ],
        };
    }

    public function label(): string
    {
        return __('access::messages.templates.'.$this->value);
    }
}
