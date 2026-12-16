<?php

namespace App\Filament\Resources\AttendanceRecords;

use App\Domain\Attendance\Models\AttendanceRecord;
use App\Filament\Resources\AttendanceRecords\Pages\ListAttendanceRecords;
use App\Filament\Resources\AttendanceRecords\Pages\ViewAttendanceRecord;
use App\Filament\Resources\AttendanceRecords\Schemas\AttendanceRecordInfolist;
use App\Filament\Resources\AttendanceRecords\Tables\AttendanceRecordsTable;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use UnitEnum;

class AttendanceRecordResource extends Resource
{
    protected static ?string $model = AttendanceRecord::class;

    protected static string|UnitEnum|null $navigationGroup = 'Attendance & Time';

    protected static ?string $navigationLabel = 'Attendance Records';

    protected static ?int $navigationSort = 1;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-clock';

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

        if ($user->hasRole('Supervisor') && $user->employee !== null) {
            $supervisorEmployee = $user->employee;

            return $query->whereHas('employee', function (Builder $empQuery) use ($supervisorEmployee): void {
                $empQuery
                    ->where('supervisor_employee_id', $supervisorEmployee->id)
                    ->orWhereHas('department', function (Builder $deptQuery) use ($supervisorEmployee): void {
                        $deptQuery->where('supervisor_employee_id', $supervisorEmployee->id);
                    });
            });
        }

        return $query->whereRaw('1 = 0');
    }

    public static function infolist(Schema $schema): Schema
    {
        return AttendanceRecordInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return AttendanceRecordsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListAttendanceRecords::route('/'),
            'view' => ViewAttendanceRecord::route('/{record}'),
        ];
    }
}
