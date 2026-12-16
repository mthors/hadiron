<?php

namespace App\Filament\Resources\ReportExports\Pages;

use App\Filament\Resources\ReportExports\ReportExportResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditReportExport extends EditRecord
{
    protected static string $resource = ReportExportResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
