<?php

namespace App\Filament\Resources\AttendanceAdjustments\Tables;

use App\Domain\Attendance\Actions\ReviewAttendanceAdjustmentAction;
use App\Domain\Attendance\Enums\AdjustmentStatus;
use App\Domain\Attendance\Models\AttendanceAdjustment;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;

class AttendanceAdjustmentsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('attendanceRecord.work_date')->label('Work Date')->date()->sortable(),
                TextColumn::make('attendanceRecord.employee.first_name')
                    ->label('Employee')
                    ->formatStateUsing(fn ($record): string => $record->attendanceRecord->employee->full_name)
                    ->searchable(),
                TextColumn::make('requester.name')->label('Requested By'),
                TextColumn::make('status')->badge(),
                TextColumn::make('created_at')->dateTime()->sortable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->recordActions([
                ViewAction::make(),
                Action::make('approve')
                    ->color('success')
                    ->visible(fn (AttendanceAdjustment $record): bool => $record->status === AdjustmentStatus::PENDING
                        && (Auth::user()?->can('approve', $record) ?? false))
                    ->form([
                        Textarea::make('comments')->label('Comments')->rows(2),
                    ])
                    ->action(function (AttendanceAdjustment $record, array $data): void {
                        app(ReviewAttendanceAdjustmentAction::class)->approve(
                            $record,
                            Auth::user(),
                            $data['comments'] ?? null,
                        );

                        Notification::make()->title('Adjustment approved and attendance recalculated.')->success()->send();
                    }),
                Action::make('reject')
                    ->color('danger')
                    ->visible(fn (AttendanceAdjustment $record): bool => $record->status === AdjustmentStatus::PENDING
                        && (Auth::user()?->can('reject', $record) ?? false))
                    ->form([
                        Textarea::make('comments')->label('Rejection Reason')->required()->rows(2),
                    ])
                    ->action(function (AttendanceAdjustment $record, array $data): void {
                        app(ReviewAttendanceAdjustmentAction::class)->reject(
                            $record,
                            Auth::user(),
                            $data['comments'],
                        );

                        Notification::make()->title('Adjustment rejected.')->warning()->send();
                    }),
            ]);
    }
}
