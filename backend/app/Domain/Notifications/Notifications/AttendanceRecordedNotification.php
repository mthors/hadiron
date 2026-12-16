<?php

namespace App\Domain\Notifications\Notifications;

use App\Domain\Attendance\Models\AttendanceEvent;
use App\Domain\Notifications\Channels\PushNotificationChannel;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

class AttendanceRecordedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly AttendanceEvent $event,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database', PushNotificationChannel::class];
    }

    public function toArray(object $notifiable): array
    {
        $status = $this->event->validation_status?->value;
        $type = $this->event->event_type?->value;

        return [
            'category' => 'ATTENDANCE',
            'event_id' => $this->event->id,
            'event_type' => $type,
            'validation_status' => $status,
            'rejection_reason' => $this->event->rejection_reason,
            'title' => $status === 'REJECTED' ? 'Attendance Rejected' : 'Attendance Recorded',
            'body' => $status === 'REJECTED'
                ? "Your {$type} was rejected ({$this->event->rejection_reason})."
                : "Your {$type} was recorded ({$status}).",
        ];
    }

    public function toPush(object $notifiable): array
    {
        $data = $this->toArray($notifiable);

        return [
            'title' => $data['title'],
            'body' => $data['body'],
            'data' => [
                'category' => 'ATTENDANCE',
                'event_id' => $this->event->id,
            ],
        ];
    }
}
