<?php

namespace App\Domain\Notifications\Channels;

use App\Domain\Notifications\Contracts\PushNotificationDriverInterface;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Log;
use Throwable;

class PushNotificationChannel
{
    public function __construct(
        private readonly PushNotificationDriverInterface $driver,
    ) {}

    public function send(object $notifiable, Notification $notification): void
    {
        if (! method_exists($notification, 'toPush')) {
            return;
        }

        try {
            $tokens = $this->resolveTokens($notifiable);

            if ($tokens === []) {
                return;
            }

            $payload = $notification->toPush($notifiable);

            $this->driver->send(
                tokens: $tokens,
                title: (string) ($payload['title'] ?? ''),
                body: (string) ($payload['body'] ?? ''),
                data: (array) ($payload['data'] ?? []),
            );
        } catch (Throwable $e) {
            Log::error('PushNotificationChannel: failed to deliver push notification', [
                'notification' => $notification::class,
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * @return array<int, string>
     */
    private function resolveTokens(object $notifiable): array
    {
        if (method_exists($notifiable, 'routeNotificationForPush')) {
            return array_values(array_filter((array) $notifiable->routeNotificationForPush()));
        }

        return [];
    }
}
