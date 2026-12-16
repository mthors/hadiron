<?php

namespace App\Filament\Resources\EmployeeSchedules\Tables;

use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class EmployeeSchedulesTable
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
                TextColumn::make('shift.name')
                    ->sortable(),
                TextColumn::make('workLocation.name')
                    ->sortable(),
                TextColumn::make('schedule_status')
                    ->badge(),
            ])
            ->filters([
                //
            ])
            ->recordActions([
                EditAction::make(),
            ]);
    }
}
