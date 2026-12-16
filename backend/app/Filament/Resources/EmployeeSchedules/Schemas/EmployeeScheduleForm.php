<?php

namespace App\Filament\Resources\EmployeeSchedules\Schemas;

use App\Domain\Scheduling\Enums\ScheduleStatus;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Schemas\Schema;

class EmployeeScheduleForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('employee_id')
                    ->relationship('employee', 'first_name')
                    ->getOptionLabelFromRecordUsing(fn ($record): string => $record->full_name)
                    ->searchable()
                    ->preload()
                    ->required(),
                Select::make('shift_id')
                    ->relationship('shift', 'name')
                    ->searchable()
                    ->preload()
                    ->required(),
                Select::make('work_location_id')
                    ->relationship('workLocation', 'name')
                    ->searchable()
                    ->preload()
                    ->required(),
                DatePicker::make('work_date')
                    ->required(),
                Select::make('schedule_status')
                    ->options(ScheduleStatus::options())
                    ->default(ScheduleStatus::PUBLISHED->value)
                    ->required(),
            ]);
    }
}
