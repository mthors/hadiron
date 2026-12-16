<?php

namespace App\Filament\Resources\Employees;

use App\Domain\Employees\Models\Employee;
use App\Filament\Resources\Employees\Pages\CreateEmployee;
use App\Filament\Resources\Employees\Pages\EditEmployee;
use App\Filament\Resources\Employees\Pages\ListEmployees;
use App\Filament\Resources\Employees\RelationManagers\DevicesRelationManager;
use App\Filament\Resources\Employees\RelationManagers\EmploymentRecordsRelationManager;
use App\Filament\Resources\Employees\Schemas\EmployeeForm;
use App\Filament\Resources\Employees\Tables\EmployeesTable;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use UnitEnum;

class EmployeeResource extends Resource
{
    protected static ?string $model = Employee::class;

    protected static string|UnitEnum|null $navigationGroup = 'People & Organization';

    protected static ?string $navigationLabel = 'Employees';

    protected static ?int $navigationSort = 1;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-users';

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery();
        $user = Auth::user();

        if ($user === null) {
            return $query->whereRaw('1 = 0');
        }

        if ($user->hasAnyRole(['Company Administrator', 'System Administrator', 'HR Administrator'])) {
            return $query;
        }

        if ($user->hasRole('Supervisor')) {
            $supervisorEmployee = $user->employee;

            if ($supervisorEmployee === null) {
                return $query->whereRaw('1 = 0');
            }

            return $query->where(function (Builder $scoped) use ($supervisorEmployee): void {
                $scoped
                    ->where('supervisor_employee_id', $supervisorEmployee->id)
                    ->orWhereHas('department', function (Builder $deptQuery) use ($supervisorEmployee): void {
                        $deptQuery->where('supervisor_employee_id', $supervisorEmployee->id);
                    });
            });
        }

        return $query->whereRaw('1 = 0');
    }

    public static function form(Schema $schema): Schema
    {
        return EmployeeForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return EmployeesTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            EmploymentRecordsRelationManager::class,
            DevicesRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListEmployees::route('/'),
            'create' => CreateEmployee::route('/create'),
            'edit' => EditEmployee::route('/{record}/edit'),
        ];
    }
}
