<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Support;

use App\Modules\Notifications\Contracts\AutomaticNotification;

abstract class AbstractNotificationRule implements AutomaticNotification
{
    public function bypassesToggle(object $event): bool
    {
        return false;
    }

    /** @return array{type: string, value?: string} */
    public function defaultTarget(): array
    {
        return ['type' => 'app_screen', 'value' => 'notifications'];
    }

    public function titleKey(): string
    {
        return "notifications::rules.{$this->key()}.title";
    }

    public function bodyKey(object $event): string
    {
        return "notifications::rules.{$this->key()}.body";
    }

    public function descriptionKey(): string
    {
        return "notifications::rules.{$this->key()}.description";
    }
}
