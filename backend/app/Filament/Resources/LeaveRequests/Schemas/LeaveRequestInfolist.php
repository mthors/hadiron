<?php

namespace App\Filament\Resources\LeaveRequests\Schemas;

use App\Domain\Leave\Models\LeaveRequest;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\URL;

class LeaveRequestInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextEntry::make('employee.full_name')->label('Employee'),
                TextEntry::make('leaveType.name')->label('Leave Type'),
                TextEntry::make('start_date')->date(),
                TextEntry::make('end_date')->date(),
                TextEntry::make('requested_days'),
                TextEntry::make('status')->badge(),
                TextEntry::make('reason')->columnSpanFull(),
                TextEntry::make('attachment_path')
                    ->label('Attachment')
                    ->formatStateUsing(fn ($state): string => $state ? 'View Signed Attachment' : '-')
                    ->url(fn (LeaveRequest $record): ?string => $record->attachment_path
                        ? URL::temporarySignedRoute('api.v1.leave.requests.attachment', now()->addMinutes(5), ['leaveRequest' => $record->id])
                        : null, true),
            ]);
    }
}
