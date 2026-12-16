<?php

namespace App\Filament\Resources\AttendanceRecords\Pages;

use App\Domain\Attendance\Actions\LogManualAttendanceAction;
use App\Domain\Attendance\Enums\AttendanceEventType;
use App\Domain\Attendance\Models\AttendanceRecord;
use App\Filament\Resources\AttendanceRecords\AttendanceRecordResource;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Illuminate\Support\Facades\Auth;

class ViewAttendanceRecord extends ViewRecord
{
    protected static string $resource = AttendanceRecordResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('logManualPunch')
                ->label('Log Manual Punch')
                ->color('warning')
                ->visible(function (): bool {
                    /** @var AttendanceRecord $record */
                    $record = $this->getRecord();

                    return $record->schedule !== null
                        && (Auth::user()?->can('logManual', $record) ?? false);
                })
                ->form([
                    Select::make('event_type')
                        ->options([
                            AttendanceEventType::CLOCK_IN->value => 'Clock In',
                            AttendanceEventType::CLOCK_OUT->value => 'Clock Out',
                        ])
                        ->required(),
                    DateTimePicker::make('recorded_at')
                        ->label('Recorded At (UTC)')
                        ->default(now())
                        ->required(),
                    Textarea::make('notes')
                        ->label('Reason (Required)')
                        ->required()
                        ->rows(3),
                ])
                ->action(function (array $data): void {
                    /** @var AttendanceRecord $record */
                    $record = $this->getRecord();

                    app(LogManualAttendanceAction::class)->execute(
                        schedule: $record->schedule,
                        eventType: AttendanceEventType::from($data['event_type']),
                        actor: Auth::user(),
                        notes: $data['notes'],
                        recordedAt: CarbonImmutable::parse($data['recorded_at'], 'UTC'),
                    );

                    Notification::make()
                        ->title('Manual attendance punch recorded.')
                        ->success()
                        ->send();

                    $this->refreshFormData([]);
                }),
        ];
    }
}
