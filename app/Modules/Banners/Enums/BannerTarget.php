<?php

declare(strict_types=1);

namespace App\Modules\Banners\Enums;

enum BannerTarget: string
{
    case None = 'none';
    case Link = 'link';
    case News = 'news';
    case Trip = 'trip';
    case Event = 'event';
    case AcademySection = 'academy_section';
    case AppScreen = 'app_screen';
    case Complaint = 'complaint';
    case Player = 'player';

    public function label(): string
    {
        return __('banners::messages.targets.'.$this->value);
    }
}
