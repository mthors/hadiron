<?php

namespace App\Filament\Resources\ReportExports\Tables;

use App\Domain\Reporting\Enums\ExportStatus;
use App\Domain\Reporting\Models\ReportExport;
use Filament\Actions\Action;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Facades\URL;

class ReportExportsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('created_at')->dateTime()->sortable(),
                TextColumn::make('report_type')->badge(),
                TextColumn::make('format')->badge(),
                TextColumn::make('status')->badge(),
                TextColumn::make('requester.name')->label('Requested By'),
                TextColumn::make('completed_at')->dateTime()->placeholder('-'),
            ])
            ->defaultSort('created_at', 'desc')
            ->recordActions([
                Action::make('download')
                    ->label('Download')
                    ->color('success')
                    ->visible(fn (ReportExport $record): bool => $record->status === ExportStatus::COMPLETED)
                    ->url(fn (ReportExport $record): string => URL::temporarySignedRoute(
                        'report-exports.download',
                        now()->addMinutes(5),
                        ['reportExport' => $record->id],
                    ), true),
            ]);
    }
}
