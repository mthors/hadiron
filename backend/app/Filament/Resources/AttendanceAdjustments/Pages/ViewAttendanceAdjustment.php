<?php

namespace App\Filament\Resources\AttendanceAdjustments\Pages;

use App\Filament\Resources\AttendanceAdjustments\AttendanceAdjustmentResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewAttendanceAdjustment extends ViewRecord
{
    protected static string $resource = AttendanceAdjustmentResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
        ];
    }
}
