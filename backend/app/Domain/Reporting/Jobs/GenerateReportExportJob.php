<?php

namespace App\Domain\Reporting\Jobs;

use App\Domain\Notifications\Notifications\ReportExportCompletedNotification;
use App\Domain\Reporting\Enums\ExportFormat;
use App\Domain\Reporting\Enums\ExportStatus;
use App\Domain\Reporting\Models\ReportExport;
use App\Domain\Reporting\Services\ReportQueryService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Storage;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\CSV\Writer as CsvWriter;
use OpenSpout\Writer\XLSX\Writer as XlsxWriter;
use Throwable;

class GenerateReportExportJob implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly string $reportExportId,
    ) {}

    public function handle(ReportQueryService $queryService): void
    {
        $export = ReportExport::with('requester')->find($this->reportExportId);

        if ($export === null || $export->requester === null) {
            return;
        }

        $export->update(['status' => ExportStatus::PROCESSING]);

        $tempPath = tempnam(sys_get_temp_dir(), 'hadiron_export_');

        try {
            $data = $queryService->build(
                $export->requester,
                $export->report_type,
                $export->filters ?? [],
            );

            $extension = strtolower($export->format->value);
            $storagePath = "report-exports/{$export->id}.{$extension}";

            if ($export->format === ExportFormat::PDF) {
                $pdf = Pdf::loadView('reports.export', $data);
                Storage::disk('private')->put($storagePath, $pdf->output());
            } else {
                $writer = $export->format === ExportFormat::XLSX
                    ? new XlsxWriter()
                    : new CsvWriter();

                $writer->openToFile($tempPath);
                $writer->addRow(Row::fromValues(array_map(
                    fn ($h): mixed => $this->neutralizeFormula($h),
                    $data['headings'],
                )));

                foreach ($data['rows'] as $row) {
                    $writer->addRow(Row::fromValues(array_map(
                        fn ($cell): mixed => $this->neutralizeFormula($cell),
                        $row,
                    )));
                }

                $writer->close();

                $stream = fopen($tempPath, 'rb');
                Storage::disk('private')->put($storagePath, $stream);
                if (is_resource($stream)) {
                    fclose($stream);
                }
            }

            $export->update([
                'status' => ExportStatus::COMPLETED,
                'storage_path' => $storagePath,
                'completed_at' => now(),
                'expires_at' => now()->addDays(7),
                'error_message' => null,
            ]);

            $export->requester->notify(new ReportExportCompletedNotification($export->refresh()));
        } catch (Throwable $e) {
            $export->update([
                'status' => ExportStatus::FAILED,
                'error_message' => $e->getMessage(),
            ]);

            $export->requester->notify(new ReportExportCompletedNotification($export->refresh()));
        } finally {
            if (is_string($tempPath) && file_exists($tempPath)) {
                @unlink($tempPath);
            }
        }
    }

    public function neutralizeFormula(mixed $value): mixed
    {
        if (! is_string($value) || $value === '') {
            return $value;
        }

        if (in_array($value[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'".$value;
        }

        return $value;
    }
}
