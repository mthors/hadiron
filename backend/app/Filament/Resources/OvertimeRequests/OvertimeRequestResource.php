<?php

namespace App\Filament\Resources\OvertimeRequests;

use App\Domain\Overtime\Enums\OvertimeRequestStatus;
use App\Domain\Overtime\Models\OvertimeRequest;
use App\Filament\Resources\OvertimeRequests\Pages\ListOvertimeRequests;
use App\Filament\Resources\OvertimeRequests\Pages\ViewOvertimeRequest;
use App\Filament\Resources\OvertimeRequests\Schemas\OvertimeRequestInfolist;
use App\Filament\Resources\OvertimeRequests\Tables\OvertimeRequestsTable;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use UnitEnum;

class OvertimeRequestResource extends Resource
{
    protected static ?string $model = OvertimeRequest::class;

    protected static string|UnitEnum|null $navigationGroup = 'Requests & Leave';

    protected static ?string $navigationLabel = 'Overtime Requests';

    protected static ?int $navigationSort = 2;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-bolt';

    public static function getNavigationBadge(): ?string
    {
        $count = static::getEloquentQuery()
            ->where('status', OvertimeRequestStatus::PENDING->value)
            ->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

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
        return OvertimeRequestInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return OvertimeRequestsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListOvertimeRequests::route('/'),
            'view' => ViewOvertimeRequest::route('/{record}'),
        ];
    }
}
