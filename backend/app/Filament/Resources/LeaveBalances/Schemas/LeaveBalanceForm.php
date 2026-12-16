<?php

namespace App\Filament\Resources\LeaveBalances\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class LeaveBalanceForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('employee_id')
                    ->relationship('employee', 'first_name')
                    ->getOptionLabelFromRecordUsing(fn ($record): string => "{$record->employee_number} — {$record->full_name}")
                    ->searchable()
                    ->preload()
                    ->required(),
                Select::make('leave_type_id')
                    ->relationship('leaveType', 'name')
                    ->searchable()
                    ->preload()
                    ->required(),
                TextInput::make('effective_year')
                    ->numeric()
                    ->integer()
                    ->default(now()->year)
                    ->required(),
                TextInput::make('entitlement_days')
                    ->numeric()
                    ->minValue(0)
                    ->required(),
                TextInput::make('used_days')
                    ->numeric()
                    ->minValue(0)
                    ->default(0)
                    ->required(),
                TextInput::make('available_days')
                    ->numeric()
                    ->minValue(0)
                    ->required(),
            ]);
    }
}
