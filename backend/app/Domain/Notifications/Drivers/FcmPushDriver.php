<?php

namespace App\Domain\Notifications\Drivers;

use App\Domain\Notifications\Contracts\PushNotificationDriverInterface;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class FcmPushDriver implements PushNotificationDriverInterface
{
    public function __construct(
        private readonly string $projectId,
        private readonly string $credentialsPath,
    ) {}

    public function send(array $tokens, string $title, string $body, array $data = []): void
    {
        if ($tokens === []) {
            return;
        }

        try {
            $accessToken = $this->resolveAccessToken();

            if ($accessToken === null) {
                Log::warning('FcmPushDriver: unable to resolve OAuth access token.');

                return;
            }

            $endpoint = "https://fcm.googleapis.com/v1/projects/{$this->projectId}/messages:send";

            foreach ($tokens as $token) {
                $response = Http::withToken($accessToken)
                    ->timeout(5)
                    ->post($endpoint, [
                        'message' => [
                            'token' => $token,
                            'notification' => [
                                'title' => $title,
                                'body' => $body,
                            ],
                            'data' => array_map('strval', $data),
                        ],
                    ]);

                if ($response->failed()) {
                    Log::warning('FcmPushDriver: FCM request failed', [
                        'status' => $response->status(),
                        'body' => $response->body(),
                    ]);
                }
            }
        } catch (Throwable $e) {
            Log::error('FcmPushDriver: exception while sending push notification', [
                'message' => $e->getMessage(),
            ]);
        }
    }

    private function resolveAccessToken(): ?string
    {
        if (! is_file($this->credentialsPath)) {
            return null;
        }

        $json = json_decode((string) file_get_contents($this->credentialsPath), true);

        return is_array($json) ? ($json['access_token'] ?? null) : null;
    }
}
