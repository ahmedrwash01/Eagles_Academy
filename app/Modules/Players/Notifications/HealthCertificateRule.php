<?php

declare(strict_types=1);

namespace App\Modules\Players\Notifications;

use App\Modules\Notifications\DTOs\AudienceSpec;
use App\Modules\Notifications\DTOs\NotificationDraft;
use App\Modules\Notifications\Enums\NotificationType;
use App\Modules\Notifications\Support\AbstractNotificationRule;
use App\Modules\Players\Events\HealthCertificateUpdateRequested;

final class HealthCertificateRule extends AbstractNotificationRule
{
    public function key(): string
    {
        return 'health_certificate_update';
    }

    public function group(): string
    {
        return 'operational';
    }

    public function order(): int
    {
        return 14;
    }

    public function type(): NotificationType
    {
        return NotificationType::Account;
    }

    public function events(): array
    {
        return [HealthCertificateUpdateRequested::class];
    }

    public function placeholders(): array
    {
        return ['player'];
    }

    public function bypassesToggle(object $event): bool
    {
        return true;
    }

    public function build(object $event): NotificationDraft
    {
        /** @var HealthCertificateUpdateRequested $event */
        $p = $event->player;

        return new NotificationDraft(
            audience: new AudienceSpec('guardians_of_players', ['player_ids' => [$p->id]], $p->branch_id),
            params: ['player' => $p->name],
            targetType: 'app_screen',
            targetValue: 'profile',
        );
    }
}
