<?php

namespace App\Filament\Resources\LeaveRequests\Tables;

use App\Domain\Leave\Actions\ReviewLeaveRequestAction;
use App\Domain\Leave\Enums\LeaveRequestStatus;
use App\Domain\Leave\Models\LeaveRequest;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;

class LeaveRequestsTable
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
                TextColumn::make('leaveType.name')->sortable(),
                TextColumn::make('start_date')->date()->sortable(),
                TextColumn::make('end_date')->date(),
                TextColumn::make('requested_days')->numeric(),
                TextColumn::make('status')->badge(),
            ])
            ->defaultSort('submitted_at', 'desc')
            ->recordActions([
                ViewAction::make(),
                Action::make('approve')
                    ->color('success')
                    ->visible(fn (LeaveRequest $record): bool => in_array($record->status, [LeaveRequestStatus::PENDING, LeaveRequestStatus::SUPERVISOR_APPROVED], true)
                        && (Auth::user()?->can('approve', $record) ?? false))
                    ->form([
                        Textarea::make('comments')->label('Comments')->rows(2),
                    ])
                    ->action(function (LeaveRequest $record, array $data): void {
                        app(ReviewLeaveRequestAction::class)->approve(
                            $record,
                            Auth::user(),
                            $data['comments'] ?? null,
                        );

                        Notification::make()->title('Leave request approved.')->success()->send();
                    }),
                Action::make('reject')
                    ->color('danger')
                    ->visible(fn (LeaveRequest $record): bool => in_array($record->status, [LeaveRequestStatus::PENDING, LeaveRequestStatus::SUPERVISOR_APPROVED], true)
                        && (Auth::user()?->can('reject', $record) ?? false))
                    ->form([
                        Textarea::make('comments')->label('Rejection Reason')->required()->rows(2),
                    ])
                    ->action(function (LeaveRequest $record, array $data): void {
                        app(ReviewLeaveRequestAction::class)->reject(
                            $record,
                            Auth::user(),
                            $data['comments'],
                        );

                        Notification::make()->title('Leave request rejected.')->warning()->send();
                    }),
            ]);
    }
}
