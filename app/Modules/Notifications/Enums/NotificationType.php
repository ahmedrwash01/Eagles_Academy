<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Enums;

enum NotificationType: string
{
    case General = 'general';
    case Payment = 'payment';
    case Training = 'training';
    case Attendance = 'attendance';
    case Rating = 'rating';
    case Lineup = 'lineup';
    case Account = 'account';
    case Trip = 'trip';
    case News = 'news';
    case Complaint = 'complaint';
    case Schedule = 'schedule';
    case Booking = 'booking';

    public function label(): string
    {
        return __('notifications::messages.types.'.$this->value);
    }
}
