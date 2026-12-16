<?php

namespace App\Filament\Resources\AttendanceAdjustments\Pages;

use App\Filament\Resources\AttendanceAdjustments\AttendanceAdjustmentResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

class EditAttendanceAdjustment extends EditRecord
{
    protected static string $resource = AttendanceAdjustmentResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
            DeleteAction::make(),
        ];
    }
}
