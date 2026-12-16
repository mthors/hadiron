<?php

namespace App\Filament\Widgets;

use App\Domain\Attendance\Enums\ValidationStatus;
use App\Domain\Attendance\Models\AttendanceEvent;
use App\Models\User;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

class FlaggedAttendanceWidget extends TableWidget
{
    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        $user = Auth::user();

        return $user !== null && $user->hasAnyRole([
            'Company Administrator',
            'HR Administrator',
            'Supervisor',
        ]);
    }

    public function table(Table $table): Table
    {
        $user = Auth::user();

        return $table
            ->heading('Flagged Attendance Events')
            ->query(function () use ($user): Builder {
                $query = AttendanceEvent::query()
                    ->where('validation_status', ValidationStatus::ACCEPTED_FLAGGED->value)
                    ->with(['employee', 'workLocation'])
                    ->orderByDesc('server_recorded_at');

                if ($user === null) {
                    return $query->whereRaw('1 = 0');
                }

                if ($user->hasAnyRole(['Company Administrator', 'HR Administrator'])) {
                    return $query;
                }

                if ($user->hasRole('Supervisor') && $user->employee !== null) {
                    $sup = $user->employee;

                    return $query->whereHas('employee', function (Builder $emp) use ($sup): void {
                        $emp->where('supervisor_employee_id', $sup->id)
                            ->orWhereHas('department', fn (Builder $dept) => $dept->where('supervisor_employee_id', $sup->id));
                    });
                }

                return $query->whereRaw('1 = 0');
            })
            ->columns([
                TextColumn::make('server_recorded_at')->label('Recorded At')->dateTime(),
                TextColumn::make('employee.employee_number')->label('Emp #'),
                TextColumn::make('employee.first_name')
                    ->label('Employee')
                    ->formatStateUsing(fn ($record): string => $record->employee->full_name),
                TextColumn::make('event_type')->badge(),
                TextColumn::make('workLocation.name')->label('Location'),
                TextColumn::make('gps_accuracy_meters')->label('GPS Acc (m)'),
                TextColumn::make('rejection_reason')->label('Flag Reason'),
            ]);
    }
}
