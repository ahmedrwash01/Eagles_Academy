<?php

declare(strict_types=1);

namespace App\Modules\Access\Enums;

enum PageKey: string
{
    case Home = 'home';
    case Players = 'players';
    case Coaches = 'coaches';
    case Schedule = 'schedule';
    case PrivateBookings = 'private-bookings';
    case Attendance = 'attendance';
    case Lineup = 'lineup';
    case Subscriptions = 'subscriptions';
    case Pos = 'pos';
    case Finance = 'finance';
    case Content = 'content';
    case AcademyPages = 'academy-pages';
    case Banners = 'banners';
    case Notifications = 'notifications';
    case Users = 'users';
    case Settings = 'settings';

    public function labelKey(): string
    {
        return 'shared::navigation.pages.'.str_replace('-', '_', $this->value);
    }

    public function icon(): string
    {
        return $this->meta()[0];
    }

    public function routeName(): string
    {
        return $this->meta()[1];
    }

    public function uri(): string
    {
        return $this->meta()[2];
    }

    public function group(): MenuGroup
    {
        return $this->meta()[3];
    }

    /** @return list<string> */
    public function activePatterns(): array
    {
        return match ($this) {
            self::Home => ['dashboard.home'],
            self::Players => ['players.*'],
            self::Coaches => ['coaches.*', 'teams.*'],
            self::Schedule => ['schedule.*', 'pitches.*'],
            self::PrivateBookings => ['private-bookings.*'],
            self::Attendance => ['attendance.*', 'ratings.*'],
            self::Lineup => ['lineup.*'],
            self::Subscriptions => ['subscriptions.*', 'billing-rules.*', 'offers.*'],
            self::Pos => ['pos.*'],
            self::Finance => ['finance.*', 'expenses.*'],
            self::Content => ['content.*', 'tournaments.*', 'trips.*', 'forum.*'],
            self::AcademyPages => ['academy-pages.*'],
            self::Banners => ['banners.*'],
            self::Notifications => ['notifications.*'],
            self::Users => ['users.*'],
            self::Settings => ['settings.*'],
        };
    }

    /**
     * @return array{0: string, 1: string, 2: string, 3: MenuGroup}
     */
    private function meta(): array
    {
        return match ($this) {
            self::Home => ['layout-dashboard', 'dashboard.home', '/dashboard', MenuGroup::Management],
            self::Players => ['users', 'players.index', '/players', MenuGroup::Management],
            self::Coaches => ['user-cog', 'coaches.index', '/coaches', MenuGroup::Management],
            self::Schedule => ['calendar-days', 'schedule.index', '/schedule', MenuGroup::Training],
            self::PrivateBookings => ['calendar-clock', 'private-bookings.index', '/private-bookings', MenuGroup::Training],
            self::Attendance => ['clipboard-check', 'attendance.index', '/attendance', MenuGroup::Training],
            self::Lineup => ['trophy', 'lineup.index', '/lineup', MenuGroup::Training],
            self::Subscriptions => ['credit-card', 'subscriptions.index', '/subscriptions', MenuGroup::Finance],
            self::Pos => ['shopping-bag', 'pos.index', '/pos', MenuGroup::Finance],
            self::Finance => ['wallet', 'finance.index', '/finance', MenuGroup::Finance],
            self::Content => ['message-square-text', 'content.index', '/content', MenuGroup::App],
            self::AcademyPages => ['file-text', 'academy-pages.index', '/academy-pages', MenuGroup::App],
            self::Banners => ['image', 'banners.index', '/banners', MenuGroup::App],
            self::Notifications => ['bell', 'notifications.index', '/notifications', MenuGroup::App],
            self::Users => ['shield-check', 'users.index', '/users', MenuGroup::System],
            self::Settings => ['settings', 'settings.index', '/settings', MenuGroup::System],
        };
    }
}
