<?php

namespace App\Filament\Resources\AttendanceRecords\Tables;

use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class AttendanceRecordsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('work_date')
                    ->date()
                    ->sortable(),
                TextColumn::make('employee.employee_number')
                    ->label('Emp #')
                    ->searchable(),
                TextColumn::make('employee.first_name')
                    ->label('Employee')
                    ->formatStateUsing(fn ($record): string => $record->employee->full_name)
                    ->searchable(),
                TextColumn::make('attendance_status')
                    ->badge(),
                TextColumn::make('actual_clock_in_at')
                    ->dateTime()
                    ->placeholder('-'),
                TextColumn::make('actual_clock_out_at')
                    ->dateTime()
                    ->placeholder('-'),
                TextColumn::make('late_minutes')
                    ->numeric(),
                TextColumn::make('worked_minutes')
                    ->numeric(),
            ])
            ->defaultSort('work_date', 'desc')
            ->filters([
                //
            ])
            ->recordActions([
                ViewAction::make(),
            ]);
    }
}
