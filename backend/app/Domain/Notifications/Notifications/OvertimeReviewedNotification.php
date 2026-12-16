<?php

namespace App\Domain\Notifications\Notifications;

use App\Domain\Notifications\Channels\PushNotificationChannel;
use App\Domain\Overtime\Models\OvertimeRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

class OvertimeReviewedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly OvertimeRequest $overtimeRequest,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database', PushNotificationChannel::class];
    }

    public function toArray(object $notifiable): array
    {
        $status = $this->overtimeRequest->status?->value;

        return [
            'category' => 'OVERTIME',
            'overtime_request_id' => $this->overtimeRequest->id,
            'status' => $status,
            'title' => 'Overtime Request Update',
            'body' => "Your overtime request is now {$status}.",
        ];
    }

    public function toPush(object $notifiable): array
    {
        $data = $this->toArray($notifiable);

        return [
            'title' => $data['title'],
            'body' => $data['body'],
            'data' => [
                'category' => 'OVERTIME',
                'overtime_request_id' => $this->overtimeRequest->id,
            ],
        ];
    }
}
