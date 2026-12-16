<?php

namespace App\Filament\Resources\AuditLogs\Tables;

use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class AuditLogsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('created_at')->dateTime()->sortable(),
                TextColumn::make('action')->searchable()->sortable(),
                TextColumn::make('entity_type')->searchable(),
                TextColumn::make('entity_id')->limit(12),
                TextColumn::make('actor.name')->label('Actor')->placeholder('System'),
                TextColumn::make('ip_address')->placeholder('-'),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                SelectFilter::make('action')
                    ->options(fn (): array => \App\Domain\Audit\Models\AuditLog::query()
                        ->distinct()
                        ->pluck('action', 'action')
                        ->all()),
                SelectFilter::make('entity_type')
                    ->options(fn (): array => \App\Domain\Audit\Models\AuditLog::query()
                        ->distinct()
                        ->pluck('entity_type', 'entity_type')
                        ->all()),
            ])
            ->recordActions([
                ViewAction::make(),
            ]);
    }
}
