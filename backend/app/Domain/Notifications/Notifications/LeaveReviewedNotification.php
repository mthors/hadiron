<?php

namespace App\Domain\Notifications\Notifications;

use App\Domain\Leave\Models\LeaveRequest;
use App\Domain\Notifications\Channels\PushNotificationChannel;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

class LeaveReviewedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly LeaveRequest $leaveRequest,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database', PushNotificationChannel::class];
    }

    public function toArray(object $notifiable): array
    {
        $status = $this->leaveRequest->status?->value;

        return [
            'category' => 'LEAVE',
            'leave_request_id' => $this->leaveRequest->id,
            'status' => $status,
            'title' => 'Leave Request Update',
            'body' => "Your leave request ({$this->leaveRequest->start_date->toDateString()}) is now {$status}.",
        ];
    }

    public function toPush(object $notifiable): array
    {
        $data = $this->toArray($notifiable);

        return [
            'title' => $data['title'],
            'body' => $data['body'],
            'data' => [
                'category' => 'LEAVE',
                'leave_request_id' => $this->leaveRequest->id,
            ],
        ];
    }
}
