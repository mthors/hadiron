<?php

namespace App\Filament\Resources\ReportExports\Pages;

use App\Domain\Employees\Models\Employee;
use App\Domain\Organization\Models\Department;
use App\Domain\Reporting\Enums\ExportFormat;
use App\Domain\Reporting\Enums\ExportStatus;
use App\Domain\Reporting\Enums\ReportType;
use App\Domain\Reporting\Jobs\GenerateReportExportJob;
use App\Domain\Reporting\Models\ReportExport;
use App\Filament\Resources\ReportExports\ReportExportResource;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Support\Facades\Auth;

class ListReportExports extends ListRecords
{
    protected static string $resource = ReportExportResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('generateExport')
                ->label('Generate Report')
                ->color('primary')
                ->form([
                    Select::make('report_type')
                        ->options(ReportType::options())
                        ->required(),
                    Select::make('format')
                        ->options(ExportFormat::options())
                        ->default(ExportFormat::XLSX->value)
                        ->required(),
                    DatePicker::make('date_from')
                        ->default(now()->startOfMonth())
                        ->required(),
                    DatePicker::make('date_to')
                        ->default(now())
                        ->required(),
                    Select::make('department_id')
                        ->label('Department (Optional)')
                        ->options(fn (): array => Department::query()->pluck('name', 'id')->all())
                        ->searchable()
                        ->nullable(),
                    Select::make('employee_id')
                        ->label('Employee (Optional)')
                        ->options(fn (): array => Employee::query()
                            ->get()
                            ->mapWithKeys(fn (Employee $e): array => [$e->id => "{$e->employee_number} — {$e->full_name}"])
                            ->all())
                        ->searchable()
                        ->nullable(),
                ])
                ->action(function (array $data): void {
                    $export = ReportExport::create([
                        'requested_by' => Auth::id(),
                        'report_type' => $data['report_type'],
                        'format' => $data['format'],
                        'filters' => [
                            'date_from' => $data['date_from'],
                            'date_to' => $data['date_to'],
                            'department_id' => $data['department_id'] ?? null,
                            'employee_id' => $data['employee_id'] ?? null,
                        ],
                        'status' => ExportStatus::PENDING,
                    ]);

                    GenerateReportExportJob::dispatch($export->id);

                    Notification::make()
                        ->title('Report export queued.')
                        ->success()
                        ->send();
                }),
        ];
    }
}
