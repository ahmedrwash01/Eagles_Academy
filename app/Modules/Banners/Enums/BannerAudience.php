<?php

declare(strict_types=1);

namespace App\Modules\Banners\Enums;

enum BannerAudience: string
{
    case All = 'all';
    case ParentsPlayers = 'parents_players';
    case Coaches = 'coaches';

    public function label(): string
    {
        return __('banners::messages.audiences.'.$this->value);
    }
}
