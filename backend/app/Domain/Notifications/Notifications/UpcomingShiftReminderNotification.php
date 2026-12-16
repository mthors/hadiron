<?php

namespace App\Domain\Notifications\Notifications;

use App\Domain\Notifications\Channels\PushNotificationChannel;
use App\Domain\Scheduling\Models\EmployeeSchedule;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

class UpcomingShiftReminderNotification extends Notification implements ShouldQueue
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
            'category' => 'UPCOMING_SHIFT',
            'schedule_id' => $this->schedule->id,
            'work_date' => $workDate,
            'title' => 'Upcoming Shift Reminder',
            'body' => "Your shift on {$workDate} starts soon.",
        ];
    }

    public function toPush(object $notifiable): array
    {
        $data = $this->toArray($notifiable);

        return [
            'title' => $data['title'],
            'body' => $data['body'],
            'data' => [
                'category' => 'UPCOMING_SHIFT',
                'schedule_id' => $this->schedule->id,
            ],
        ];
    }
}
