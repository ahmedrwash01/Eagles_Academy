<?php

declare(strict_types=1);

namespace App\Modules\Settings\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

final class SettingsUpdated
{
    use Dispatchable;
    use SerializesModels;

    /** @param list<string> $changedKeys */
    public function __construct(
        public readonly array $changedKeys,
    ) {}
}
