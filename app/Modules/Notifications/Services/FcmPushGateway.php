<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Services;

use App\Modules\Notifications\Contracts\PushGateway;
use App\Modules\Notifications\DTOs\PushMessage;
use App\Modules\Notifications\DTOs\PushResult;
use Illuminate\Support\Facades\Http;

final class FcmPushGateway implements PushGateway
{
    public function send(PushMessage $message, array $tokens): PushResult
    {
        $credsPath = (string) config('notifications.fcm.credentials');
        if ($credsPath === '' || ! is_file($credsPath)) {
            return new PushResult(failedTokens: array_fill_keys($tokens, 'FCM credentials not configured'));
        }

        $creds = json_decode((string) file_get_contents($credsPath), true);
        $projectId = (string) (config('notifications.fcm.project_id') ?: ($creds['project_id'] ?? ''));
        $accessToken = is_array($creds) ? $this->accessToken($creds) : null;

        if ($projectId === '' || $accessToken === null) {
            return new PushResult(failedTokens: array_fill_keys($tokens, 'Invalid FCM credentials'));
        }

        $succeeded = [];
        $failed = [];
        $invalid = [];
        $url = "https://fcm.googleapis.com/v1/projects/{$projectId}/messages:send";

        foreach ($tokens as $token) {
            $res = Http::withToken($accessToken)->post($url, [
                'message' => [
                    'token' => $token,
                    'notification' => ['title' => $message->title, 'body' => $message->body],
                    'data' => array_map(static fn ($v): string => (string) $v, $message->data),
                    'android' => [
                        'notification' => [
                            'channel_id' => 'academy_whistle',
                            'sound' => 'whistle',
                        ],
                    ],
                    'apns' => [
                        'payload' => [
                            'aps' => [
                                'sound' => 'whistle.caf',
                            ],
                        ],
                    ],
                ],
            ]);

            if ($res->successful()) {
                $succeeded[] = $token;
            } else {
                $err = (string) ($res->json('error.status') ?? $res->body());
                $failed[$token] = $err;
                if (in_array($err, ['NOT_FOUND', 'UNREGISTERED', 'INVALID_ARGUMENT'], true)) {
                    $invalid[] = $token;
                }
            }
        }

        return new PushResult($succeeded, $failed, $invalid);
    }

    /** @param array<string, mixed> $creds */
    private function accessToken(array $creds): ?string
    {
        $now = time();
        $header = rtrim(strtr(base64_encode((string) json_encode(['alg' => 'RS256', 'typ' => 'JWT'])), '+/', '-_'), '=');
        $claims = rtrim(strtr(base64_encode((string) json_encode([
            'iss' => $creds['client_email'] ?? '',
            'scope' => 'https://www.googleapis.com/auth/firebase.messaging',
            'aud' => 'https://oauth2.googleapis.com/token',
            'iat' => $now,
            'exp' => $now + 3600,
        ])), '+/', '-_'), '=');

        $signature = '';
        $key = (string) ($creds['private_key'] ?? '');
        if ($key === '' || ! openssl_sign("{$header}.{$claims}", $signature, $key, 'SHA256')) {
            return null;
        }

        $jwt = "{$header}.{$claims}.".rtrim(strtr(base64_encode($signature), '+/', '-_'), '=');
        $res = Http::asForm()->post('https://oauth2.googleapis.com/token', [
            'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
            'assertion' => $jwt,
        ]);

        return $res->successful() ? (string) $res->json('access_token') : null;
    }
}
