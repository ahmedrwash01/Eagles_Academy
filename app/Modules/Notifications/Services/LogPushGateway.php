<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Services;

use App\Modules\Notifications\Contracts\PushGateway;
use App\Modules\Notifications\DTOs\PushMessage;
use App\Modules\Notifications\DTOs\PushResult;
use Illuminate\Support\Facades\Log;

final class LogPushGateway implements PushGateway
{
    public function send(PushMessage $message, array $tokens): PushResult
    {
        foreach ($tokens as $token) {
            Log::info('push.notification', [
                'token' => $token,
                'type' => $message->type,
                'title' => $message->title,
                'body' => $message->body,
                'data' => $message->data,
            ]);
        }

        return new PushResult(succeededTokens: $tokens);
    }
}
