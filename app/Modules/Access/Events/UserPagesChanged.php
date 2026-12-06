<?php

declare(strict_types=1);

namespace App\Modules\Access\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

final class UserPagesChanged
{
    use Dispatchable;
    use SerializesModels;

    /**
     * @param  list<string>  $added
     * @param  list<string>  $removed
     */
    public function __construct(
        public readonly int $userId,
        public readonly array $added,
        public readonly array $removed,
    ) {}
}
