<?php

use App\Domain\Reporting\Models\ReportExport;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;

Route::get('/', fn () => redirect('/admin'));

Route::get('/exports/{reportExport}/download', function (ReportExport $reportExport) {
    Gate::authorize('download', $reportExport);

    if ($reportExport->storage_path === null || ! Storage::disk('private')->exists($reportExport->storage_path)) {
        abort(404);
    }

    return Storage::disk('private')->download($reportExport->storage_path);
})->middleware(['auth', 'signed'])->name('report-exports.download');
