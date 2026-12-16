<?php

namespace App\Domain\Notifications\Notifications;

use App\Domain\Notifications\Channels\PushNotificationChannel;
use App\Domain\Reporting\Enums\ExportStatus;
use App\Domain\Reporting\Models\ReportExport;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

class ReportExportCompletedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly ReportExport $export,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database', PushNotificationChannel::class];
    }

    public function toArray(object $notifiable): array
    {
        $isCompleted = $this->export->status === ExportStatus::COMPLETED;

        return [
            'category' => 'REPORT_EXPORT',
            'report_export_id' => $this->export->id,
            'status' => $this->export->status?->value,
            'title' => $isCompleted ? 'Report Export Ready' : 'Report Export Failed',
            'body' => $isCompleted
                ? "Your {$this->export->report_type->value} ({$this->export->format->value}) export is ready."
                : "Your {$this->export->report_type->value} export failed.",
        ];
    }

    public function toPush(object $notifiable): array
    {
        $data = $this->toArray($notifiable);

        return [
            'title' => $data['title'],
            'body' => $data['body'],
            'data' => [
                'category' => 'REPORT_EXPORT',
                'report_export_id' => $this->export->id,
            ],
        ];
    }
}
