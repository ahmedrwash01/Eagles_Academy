<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Contracts;

use App\Modules\Notifications\DTOs\PushMessage;
use App\Modules\Notifications\DTOs\PushResult;

interface PushGateway
{
    /** @param list<string> $tokens */
    public function send(PushMessage $message, array $tokens): PushResult;
}
