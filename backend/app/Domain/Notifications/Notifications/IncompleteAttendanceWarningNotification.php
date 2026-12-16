<?php

namespace App\Domain\Notifications\Notifications;

use App\Domain\Notifications\Channels\PushNotificationChannel;
use App\Domain\Scheduling\Models\EmployeeSchedule;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

class IncompleteAttendanceWarningNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly EmployeeSchedule $schedule,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database', PushNotificationChannel::class];
    }

    public function toArray(object $notifiable): array
    {
        $workDate = $this->schedule->work_date->toDateString();

        return [
            'category' => 'INCOMPLETE_ATTENDANCE',
            'schedule_id' => $this->schedule->id,
            'work_date' => $workDate,
            'title' => 'Incomplete Attendance Warning',
            'body' => "You have not clocked out for your shift on {$workDate}.",
        ];
    }

    public function toPush(object $notifiable): array
    {
        $data = $this->toArray($notifiable);

        return [
            'title' => $data['title'],
            'body' => $data['body'],
            'data' => [
                'category' => 'INCOMPLETE_ATTENDANCE',
                'schedule_id' => $this->schedule->id,
            ],
        ];
    }
}
