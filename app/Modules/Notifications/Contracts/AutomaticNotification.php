<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Contracts;

use App\Modules\Notifications\DTOs\NotificationDraft;
use App\Modules\Notifications\Enums\NotificationType;

interface AutomaticNotification
{
    public function key(): string;

    public function group(): string;

    public function order(): int;

    public function type(): NotificationType;

    /** @return list<class-string> */
    public function events(): array;

    /** @return list<string> */
    public function placeholders(): array;

    public function bypassesToggle(object $event): bool;

    /** @return array{type: string, value?: string} */
    public function defaultTarget(): array;

    public function titleKey(): string;

    public function bodyKey(object $event): string;

    public function descriptionKey(): string;

    public function build(object $event): ?NotificationDraft;
}
