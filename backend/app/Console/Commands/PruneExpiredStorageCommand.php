<?php

namespace App\Console\Commands;

use App\Domain\Attendance\Enums\ValidationStatus;
use App\Domain\Attendance\Models\AttendanceEvidence;
use App\Domain\Reporting\Models\ReportExport;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class PruneExpiredStorageCommand extends Command
{
    protected $signature = 'storage:prune-expired';

    protected $description = 'Prune expired report exports and old rejected attendance evidence from private storage';

    public function handle(): int
    {
        $prunedExports = 0;

        ReportExport::query()
            ->whereNotNull('storage_path')
            ->whereNotNull('expires_at')
            ->where('expires_at', '<', now())
            ->chunkById(100, function ($exports) use (&$prunedExports): void {
                foreach ($exports as $export) {
                    if ($export->storage_path !== null && Storage::disk('private')->exists($export->storage_path)) {
                        Storage::disk('private')->delete($export->storage_path);
                    }

                    $export->update(['storage_path' => null]);
                    $prunedExports++;
                }
            });

        $retentionDays = max(1, (int) config('hadiron.retention.rejected_evidence_days', 30));
        $cutoff = now()->subDays($retentionDays);
        $prunedEvidence = 0;

        AttendanceEvidence::query()
            ->whereHas('attendanceEvent', function ($query) use ($cutoff): void {
                $query->where('validation_status', ValidationStatus::REJECTED->value)
                    ->where('server_recorded_at', '<', $cutoff);
            })
            ->chunkById(100, function ($evidences) use (&$prunedEvidence): void {
                foreach ($evidences as $evidence) {
                    if ($evidence->storage_path !== null && Storage::disk('private')->exists($evidence->storage_path)) {
                        Storage::disk('private')->delete($evidence->storage_path);
                    }

                    $evidence->delete();
                    $prunedEvidence++;
                }
            });

        $this->info("Pruned {$prunedExports} expired export(s) and {$prunedEvidence} rejected evidence file(s).");

        return self::SUCCESS;
    }
}
