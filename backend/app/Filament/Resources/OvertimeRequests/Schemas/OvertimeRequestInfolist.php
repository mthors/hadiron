<?php

namespace App\Filament\Resources\OvertimeRequests\Schemas;

use App\Domain\Overtime\Models\OvertimeRequest;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\URL;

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
                TextEntry::make('start_evidence_link')
                    ->label('Start Selfie Evidence')
                    ->getStateUsing(fn (OvertimeRequest $record): string => ! empty($record->overtimeRecord?->start_evidence_metadata['storage_path']) ? 'View Start Selfie' : '-')
                    ->url(fn (OvertimeRequest $record): ?string => ! empty($record->overtimeRecord?->start_evidence_metadata['storage_path'])
                        ? URL::temporarySignedRoute('api.v1.overtime.requests.evidence', now()->addMinutes(5), ['overtimeRequest' => $record->id, 'type' => 'start'])
                        : null, true),
                TextEntry::make('end_evidence_link')
                    ->label('End Selfie Evidence')
                    ->getStateUsing(fn (OvertimeRequest $record): string => ! empty($record->overtimeRecord?->end_evidence_metadata['storage_path']) ? 'View End Selfie' : '-')
                    ->url(fn (OvertimeRequest $record): ?string => ! empty($record->overtimeRecord?->end_evidence_metadata['storage_path'])
                        ? URL::temporarySignedRoute('api.v1.overtime.requests.evidence', now()->addMinutes(5), ['overtimeRequest' => $record->id, 'type' => 'end'])
                        : null, true),
                TextEntry::make('reason')->columnSpanFull(),
            ]);
    }
}
