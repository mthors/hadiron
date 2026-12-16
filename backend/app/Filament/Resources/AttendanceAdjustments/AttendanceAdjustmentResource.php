<?php

namespace App\Filament\Resources\AttendanceAdjustments;

use App\Domain\Attendance\Models\AttendanceAdjustment;
use App\Filament\Resources\AttendanceAdjustments\Pages\ListAttendanceAdjustments;
use App\Filament\Resources\AttendanceAdjustments\Pages\ViewAttendanceAdjustment;
use App\Filament\Resources\AttendanceAdjustments\Schemas\AttendanceAdjustmentInfolist;
use App\Filament\Resources\AttendanceAdjustments\Tables\AttendanceAdjustmentsTable;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

class AttendanceAdjustmentResource extends Resource
{
    protected static ?string $model = AttendanceAdjustment::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedAdjustmentsHorizontal;

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery();
        $user = Auth::user();

        if ($user === null) {
            return $query->whereRaw('1 = 0');
        }

        if ($user->hasAnyRole(['Company Administrator', 'HR Administrator'])) {
            return $query;
        }

        if ($user->hasRole('Supervisor') && $user->employee !== null) {
            $supervisorEmployee = $user->employee;

            return $query->whereHas('attendanceRecord.employee', function (Builder $empQuery) use ($supervisorEmployee): void {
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
        return AttendanceAdjustmentInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return AttendanceAdjustmentsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListAttendanceAdjustments::route('/'),
            'view' => ViewAttendanceAdjustment::route('/{record}'),
        ];
    }
}
