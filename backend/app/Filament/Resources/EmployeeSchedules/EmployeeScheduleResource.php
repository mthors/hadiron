<?php

namespace App\Filament\Resources\EmployeeSchedules;

use App\Domain\Scheduling\Models\EmployeeSchedule;
use App\Filament\Resources\EmployeeSchedules\Pages\CreateEmployeeSchedule;
use App\Filament\Resources\EmployeeSchedules\Pages\EditEmployeeSchedule;
use App\Filament\Resources\EmployeeSchedules\Pages\ListEmployeeSchedules;
use App\Filament\Resources\EmployeeSchedules\Schemas\EmployeeScheduleForm;
use App\Filament\Resources\EmployeeSchedules\Tables\EmployeeSchedulesTable;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class EmployeeScheduleResource extends Resource
{
    protected static ?string $model = EmployeeSchedule::class;

    protected static string|UnitEnum|null $navigationGroup = 'Attendance & Time';

    protected static ?string $navigationLabel = 'Schedules';

    protected static ?int $navigationSort = 3;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-calendar-days';

    public static function form(Schema $schema): Schema
    {
        return EmployeeScheduleForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return EmployeeSchedulesTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListEmployeeSchedules::route('/'),
            'create' => CreateEmployeeSchedule::route('/create'),
            'edit' => EditEmployeeSchedule::route('/{record}/edit'),
        ];
    }
}
