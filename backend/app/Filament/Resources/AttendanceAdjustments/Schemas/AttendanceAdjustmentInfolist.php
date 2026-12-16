<?php

namespace App\Filament\Resources\AttendanceAdjustments\Schemas;

use Filament\Infolists\Components\KeyValueEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Schema;

class AttendanceAdjustmentInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextEntry::make('attendanceRecord.work_date')->label('Work Date')->date(),
                TextEntry::make('attendanceRecord.employee.full_name')->label('Employee'),
                TextEntry::make('requester.name')->label('Requested By'),
                TextEntry::make('status')->badge(),
                KeyValueEntry::make('original_values')->label('Original Values'),
                KeyValueEntry::make('proposed_values')->label('Proposed Values'),
                TextEntry::make('reason')->columnSpanFull(),
            ]);
    }
}
