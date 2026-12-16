<?php

namespace App\Filament\Resources\AttendanceRecords\Schemas;

use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\URL;

class AttendanceRecordInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextEntry::make('work_date')->date(),
                TextEntry::make('employee.full_name')->label('Employee'),
                TextEntry::make('attendance_status')->badge(),
                TextEntry::make('actual_clock_in_at')->dateTime()->placeholder('-'),
                TextEntry::make('actual_clock_out_at')->dateTime()->placeholder('-'),
                TextEntry::make('late_minutes'),
                TextEntry::make('early_departure_minutes'),
                TextEntry::make('worked_minutes'),
                RepeatableEntry::make('schedule.attendanceEvents')
                    ->label('Immutable Attendance Events')
                    ->schema([
                        TextEntry::make('event_type')->badge(),
                        TextEntry::make('source')->badge(),
                        TextEntry::make('validation_status')->badge(),
                        TextEntry::make('rejection_reason')->placeholder('-'),
                        TextEntry::make('server_recorded_at')->dateTime(),
                        TextEntry::make('evidence.id')
                            ->label('Selfie Evidence')
                            ->formatStateUsing(fn ($state): string => $state ? 'View Signed Evidence' : '-')
                            ->url(fn ($state): ?string => $state
                                ? URL::temporarySignedRoute('api.v1.evidence.view', now()->addMinutes(5), ['evidence' => $state])
                                : null, true),
                    ])
                    ->columnSpanFull(),
            ]);
    }
}
