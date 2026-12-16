<?php

namespace App\Filament\Resources\LeaveBalances\Tables;

use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class LeaveBalancesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('effective_year')->sortable(),
                TextColumn::make('employee.employee_number')->label('Emp #')->searchable(),
                TextColumn::make('employee.first_name')
                    ->label('Employee')
                    ->formatStateUsing(fn ($record): string => $record->employee->full_name)
                    ->searchable(),
                TextColumn::make('leaveType.name')->sortable(),
                TextColumn::make('entitlement_days')->numeric(),
                TextColumn::make('used_days')->numeric(),
                TextColumn::make('available_days')->numeric(),
            ])
            ->recordActions([
                EditAction::make(),
            ]);
    }
}
