<?php

declare(strict_types=1);

namespace App\Modules\Banners\Enums;

enum AppScreen: string
{
    case PrivateTraining = 'private_training';
    case Subscriptions = 'subscriptions';
    case Schedule = 'schedule';
    case Profile = 'profile';
    case News = 'news';
    case Notifications = 'notifications';

    public function label(): string
    {
        return __('banners::messages.screens.'.$this->value);
    }
}
