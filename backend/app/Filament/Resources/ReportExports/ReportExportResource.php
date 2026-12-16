<?php

namespace App\Filament\Resources\ReportExports;

use App\Domain\Reporting\Models\ReportExport;
use App\Filament\Resources\ReportExports\Pages\ListReportExports;
use App\Filament\Resources\ReportExports\Tables\ReportExportsTable;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use UnitEnum;

class ReportExportResource extends Resource
{
    protected static ?string $model = ReportExport::class;

    protected static string|UnitEnum|null $navigationGroup = 'Reports & System';

    protected static ?string $navigationLabel = 'Report Exports';

    protected static ?int $navigationSort = 1;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-arrow-down-tray';

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery();
        $user = Auth::user();

        if ($user === null) {
            return $query->whereRaw('1 = 0');
        }

        if ($user->hasRole('Company Administrator')) {
            return $query;
        }

        return $query->where('requested_by', $user->id);
    }

    public static function table(Table $table): Table
    {
        return ReportExportsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListReportExports::route('/'),
        ];
    }
}
