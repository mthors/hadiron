<?php

namespace App\Filament\Resources\AttendanceAdjustments\Pages;

use App\Domain\Attendance\Actions\RequestAttendanceAdjustmentAction;
use App\Domain\Attendance\Enums\AttendanceStatus;
use App\Domain\Attendance\Models\AttendanceRecord;
use App\Filament\Resources\AttendanceAdjustments\AttendanceAdjustmentResource;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Support\Facades\Auth;

class ListAttendanceAdjustments extends ListRecords
{
    protected static string $resource = AttendanceAdjustmentResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('requestAdjustment')
                ->label('Request Adjustment')
                ->form([
                    Select::make('attendance_record_id')
                        ->label('Attendance Record')
                        ->options(fn (): array => AttendanceRecord::query()
                            ->with('employee')
                            ->orderByDesc('work_date')
                            ->limit(100)
                            ->get()
                            ->mapWithKeys(fn (AttendanceRecord $record): array => [
                                $record->id => "{$record->work_date->toDateString()} — {$record->employee->full_name} ({$record->attendance_status->value})",
                            ])
                            ->all())
                        ->searchable()
                        ->required(),
                    DateTimePicker::make('actual_clock_in_at')
                        ->label('Proposed Clock In (UTC)')
                        ->nullable(),
                    DateTimePicker::make('actual_clock_out_at')
                        ->label('Proposed Clock Out (UTC)')
                        ->nullable(),
                    Select::make('attendance_status')
                        ->label('Proposed Status')
                        ->options([
                            AttendanceStatus::PRESENT->value => 'PRESENT',
                            AttendanceStatus::LATE->value => 'LATE',
                            AttendanceStatus::EARLY_DEPARTURE->value => 'EARLY_DEPARTURE',
                            AttendanceStatus::ABSENT->value => 'ABSENT',
                            AttendanceStatus::INCOMPLETE->value => 'INCOMPLETE',
                            AttendanceStatus::ON_LEAVE->value => 'ON_LEAVE',
                        ])
                        ->nullable(),
                    Textarea::make('reason')
                        ->required()
                        ->rows(3),
                ])
                ->action(function (array $data): void {
                    $record = AttendanceRecord::findOrFail($data['attendance_record_id']);
                    $proposed = array_filter([
                        'actual_clock_in_at' => ! empty($data['actual_clock_in_at'])
                            ? CarbonImmutable::parse($data['actual_clock_in_at'], 'UTC')->toIso8601String()
                            : null,
                        'actual_clock_out_at' => ! empty($data['actual_clock_out_at'])
                            ? CarbonImmutable::parse($data['actual_clock_out_at'], 'UTC')->toIso8601String()
                            : null,
                        'attendance_status' => $data['attendance_status'] ?? null,
                    ], fn ($value): bool => $value !== null);

                    app(RequestAttendanceAdjustmentAction::class)->execute(
                        record: $record,
                        requester: Auth::user(),
                        proposedValues: $proposed,
                        reason: $data['reason'],
                    );

                    Notification::make()->title('Attendance adjustment requested.')->success()->send();
                }),
        ];
    }
}
