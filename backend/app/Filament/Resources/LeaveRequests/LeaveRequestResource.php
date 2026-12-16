<?php

namespace App\Filament\Resources\LeaveRequests;

use App\Domain\Leave\Enums\LeaveRequestStatus;
use App\Domain\Leave\Models\LeaveRequest;
use App\Filament\Resources\LeaveRequests\Pages\ListLeaveRequests;
use App\Filament\Resources\LeaveRequests\Pages\ViewLeaveRequest;
use App\Filament\Resources\LeaveRequests\Schemas\LeaveRequestInfolist;
use App\Filament\Resources\LeaveRequests\Tables\LeaveRequestsTable;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use UnitEnum;

class LeaveRequestResource extends Resource
{
    protected static ?string $model = LeaveRequest::class;

    protected static string|UnitEnum|null $navigationGroup = 'Requests & Leave';

    protected static ?string $navigationLabel = 'Leave Requests';

    protected static ?int $navigationSort = 1;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-document-text';

    public static function getNavigationBadge(): ?string
    {
        $count = static::getEloquentQuery()
            ->where('status', LeaveRequestStatus::PENDING->value)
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
        return LeaveRequestInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return LeaveRequestsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListLeaveRequests::route('/'),
            'view' => ViewLeaveRequest::route('/{record}'),
        ];
    }
}
