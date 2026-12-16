<?php

namespace App\Filament\Resources\OvertimeRequests\Tables;

use App\Domain\Overtime\Actions\ReviewOvertimeRequestAction;
use App\Domain\Overtime\Actions\VerifyOvertimeRecordAction;
use App\Domain\Overtime\Enums\OvertimeRecordStatus;
use App\Domain\Overtime\Enums\OvertimeRequestStatus;
use App\Domain\Overtime\Models\OvertimeRequest;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;

class OvertimeRequestsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('employee.employee_number')->label('Emp #')->searchable(),
                TextColumn::make('employee.first_name')
                    ->label('Employee')
                    ->formatStateUsing(fn ($record): string => $record->employee->full_name)
                    ->searchable(),
                TextColumn::make('requested_start_at')->dateTime()->sortable(),
                TextColumn::make('requested_minutes')->label('Planned (m)')->numeric(),
                TextColumn::make('overtimeRecord.actual_minutes')->label('Actual (m)')->numeric()->placeholder('-'),
                TextColumn::make('overtimeRecord.verified_minutes')->label('Verified (m)')->numeric()->placeholder('-'),
                TextColumn::make('status')->badge(),
                TextColumn::make('overtimeRecord.status')->label('Execution')->badge()->placeholder('-'),
            ])
            ->defaultSort('submitted_at', 'desc')
            ->recordActions([
                ViewAction::make(),
                Action::make('approve')
                    ->color('success')
                    ->visible(fn (OvertimeRequest $record): bool => $record->status === OvertimeRequestStatus::PENDING
                        && (Auth::user()?->can('approve', $record) ?? false))
                    ->form([
                        Textarea::make('comments')->label('Comments')->rows(2),
                    ])
                    ->action(function (OvertimeRequest $record, array $data): void {
                        app(ReviewOvertimeRequestAction::class)->approve(
                            $record,
                            Auth::user(),
                            $data['comments'] ?? null,
                        );

                        Notification::make()->title('Overtime request approved.')->success()->send();
                    }),
                Action::make('reject')
                    ->color('danger')
                    ->visible(fn (OvertimeRequest $record): bool => $record->status === OvertimeRequestStatus::PENDING
                        && (Auth::user()?->can('reject', $record) ?? false))
                    ->form([
                        Textarea::make('comments')->label('Rejection Reason')->required()->rows(2),
                    ])
                    ->action(function (OvertimeRequest $record, array $data): void {
                        app(ReviewOvertimeRequestAction::class)->reject(
                            $record,
                            Auth::user(),
                            $data['comments'],
                        );

                        Notification::make()->title('Overtime request rejected.')->warning()->send();
                    }),
                Action::make('verifyMinutes')
                    ->label('Verify Minutes')
                    ->color('primary')
                    ->visible(fn (OvertimeRequest $record): bool => $record->overtimeRecord !== null
                        && $record->overtimeRecord->status === OvertimeRecordStatus::COMPLETED
                        && (Auth::user()?->can('verify', $record->overtimeRecord) ?? false))
                    ->form([
                        TextInput::make('verified_minutes')
                            ->label('Verified Overtime Minutes')
                            ->numeric()
                            ->integer()
                            ->minValue(0)
                            ->default(fn (OvertimeRequest $record): int => (int) ($record->overtimeRecord?->actual_minutes ?? 0))
                            ->helperText(fn (OvertimeRequest $record): string => "Planned: {$record->requested_minutes}m | Actual: {$record->overtimeRecord?->actual_minutes}m")
                            ->required(),
                        Textarea::make('comments')->label('Comments')->rows(2),
                    ])
                    ->action(function (OvertimeRequest $record, array $data): void {
                        app(VerifyOvertimeRecordAction::class)->execute(
                            $record->overtimeRecord,
                            Auth::user(),
                            (int) $data['verified_minutes'],
                            $data['comments'] ?? null,
                        );

                        Notification::make()->title('Overtime minutes verified.')->success()->send();
                    }),
            ]);
    }
}
