<?php

namespace App\Filament\Resources\AuditLogs\Schemas;

use App\Domain\Audit\Models\AuditLog;
use Filament\Infolists\Components\KeyValueEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Auth;

class AuditLogInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextEntry::make('created_at')->dateTime(),
                TextEntry::make('action'),
                TextEntry::make('entity_type'),
                TextEntry::make('entity_id'),
                TextEntry::make('actor.name')->label('Actor')->placeholder('System'),
                TextEntry::make('ip_address')->placeholder('-'),
                KeyValueEntry::make('before_values')
                    ->label('Before Values')
                    ->getStateUsing(fn (AuditLog $record): ?array => AuditLog::maskValuesFor(Auth::user(), $record->before_values)),
                KeyValueEntry::make('after_values')
                    ->label('After Values')
                    ->getStateUsing(fn (AuditLog $record): ?array => AuditLog::maskValuesFor(Auth::user(), $record->after_values)),
            ]);
    }
}
