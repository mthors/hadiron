<?php

namespace App\Domain\Notifications\Drivers;

use App\Domain\Notifications\Contracts\PushNotificationDriverInterface;
use Illuminate\Support\Facades\Log;

class NullPushDriver implements PushNotificationDriverInterface
{
    public function send(array $tokens, string $title, string $body, array $data = []): void
    {
        if ($tokens === []) {
            return;
        }

        Log::info('NullPushDriver: simulated push notification', [
            'token_count' => count($tokens),
            'title' => $title,
            'body' => $body,
        ]);
    }
}
