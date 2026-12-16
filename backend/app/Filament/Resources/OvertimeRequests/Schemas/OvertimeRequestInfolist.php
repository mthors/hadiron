<?php

namespace App\Filament\Resources\OvertimeRequests\Schemas;

use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Schema;

class OvertimeRequestInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextEntry::make('employee.full_name')->label('Employee'),
                TextEntry::make('status')->badge(),
                TextEntry::make('requested_start_at')->dateTime(),
                TextEntry::make('requested_end_at')->dateTime(),
                TextEntry::make('requested_minutes')->label('Planned Minutes'),
                TextEntry::make('overtimeRecord.status')->label('Execution Status')->badge()->placeholder('-'),
                TextEntry::make('overtimeRecord.actual_start_at')->dateTime()->placeholder('-'),
                TextEntry::make('overtimeRecord.actual_end_at')->dateTime()->placeholder('-'),
                TextEntry::make('overtimeRecord.actual_minutes')->label('Actual Minutes')->placeholder('-'),
                TextEntry::make('overtimeRecord.verified_minutes')->label('Verified Minutes')->placeholder('-'),
                TextEntry::make('reason')->columnSpanFull(),
            ]);
    }
}
