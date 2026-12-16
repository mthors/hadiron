<?php

namespace App\Filament\Resources\Shifts\Schemas;

use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class ShiftForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->required()
                    ->maxLength(255),
                TimePicker::make('start_time')
                    ->seconds(false)
                    ->required(),
                TimePicker::make('end_time')
                    ->seconds(false)
                    ->required(),
                TextInput::make('break_duration_minutes')
                    ->numeric()
                    ->integer()
                    ->minValue(0)
                    ->default(60)
                    ->required(),
                TextInput::make('grace_period_minutes')
                    ->numeric()
                    ->integer()
                    ->minValue(0)
                    ->default(0)
                    ->required(),
                TextInput::make('required_work_minutes')
                    ->numeric()
                    ->integer()
                    ->minValue(1)
                    ->default(480)
                    ->required(),
                CheckboxList::make('applicable_weekdays')
                    ->options([
                        1 => 'Monday',
                        2 => 'Tuesday',
                        3 => 'Wednesday',
                        4 => 'Thursday',
                        5 => 'Friday',
                        6 => 'Saturday',
                        7 => 'Sunday',
                    ])
                    ->default([1, 2, 3, 4, 5])
                    ->columns(4)
                    ->required(),
                Toggle::make('is_overnight')
                    ->default(false),
                Toggle::make('is_active')
                    ->default(true),
            ]);
    }
}
