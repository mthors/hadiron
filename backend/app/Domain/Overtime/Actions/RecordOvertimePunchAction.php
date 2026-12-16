<?php

namespace App\Domain\Overtime\Actions;

use App\Domain\Attendance\Enums\ValidationStatus;
use App\Domain\Attendance\Services\AttendanceNonceService;
use App\Domain\Attendance\Services\GeofenceValidatorService;
use App\Domain\Audit\Services\AuditLoggerService;
use App\Domain\Employees\Enums\DeviceStatus;
use App\Domain\Employees\Models\Employee;
use App\Domain\Employees\Models\EmployeeDevice;
use App\Domain\Overtime\Enums\OvertimeRecordStatus;
use App\Domain\Overtime\Enums\OvertimeRequestStatus;
use App\Domain\Overtime\Models\OvertimeRecord;
use App\Domain\Overtime\Models\OvertimeRequest;
use Carbon\CarbonImmutable;
use DomainException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

class RecordOvertimePunchAction
{
    private const MAX_SELFIE_BYTES = 2097152;

    private const ALLOWED_MIME_TYPES = [
        'image/jpeg',
        'image/png',
        'image/webp',
    ];

    public function __construct(
        private readonly GeofenceValidatorService $geofenceValidator,
        private readonly AttendanceNonceService $nonceService,
        private readonly AuditLoggerService $auditLogger,
    ) {}

    /**
     * @param  'START'|'END'  $punchType
     * @param  array<string, mixed>  $deviceMetadata
     */
    public function execute(
        Employee $employee,
        OvertimeRequest $overtimeRequest,
        string $punchType,
        UploadedFile $selfie,
        float $latitude,
        float $longitude,
        float $gpsAccuracyMeters,
        string $challengeNonce,
        string $deviceId,
        array $deviceMetadata = [],
    ): OvertimeRecord {
        if ($overtimeRequest->employee_id !== $employee->id) {
            throw new DomainException('Overtime request does not belong to this employee.');
        }

        if ($overtimeRequest->status !== OvertimeRequestStatus::APPROVED) {
            throw new DomainException('Overtime request must be approved before punching.');
        }

        $mimeType = $selfie->getMimeType() ?? $selfie->getClientMimeType();
        $fileSize = (int) $selfie->getSize();

        if (! in_array($mimeType, self::ALLOWED_MIME_TYPES, true)) {
            throw new DomainException('Selfie must be a JPEG, PNG, or WebP image.');
        }

        if ($fileSize <= 0 || $fileSize > self::MAX_SELFIE_BYTES) {
            throw new DomainException('Selfie file size must not exceed 2 MB.');
        }

        $checksum = hash_file('sha256', $selfie->getRealPath());
        $extension = $selfie->guessExtension() ?: 'jpg';
        $storagePath = "overtime-evidence/{$employee->id}/".Str::uuid()->toString().".{$extension}";

        $stored = Storage::disk('private')->putFileAs(
            dirname($storagePath),
            $selfie,
            basename($storagePath),
        );

        if ($stored === false) {
            throw new DomainException('Failed to store overtime evidence.');
        }

        try {
            return DB::transaction(function () use (
                $employee,
                $overtimeRequest,
                $punchType,
                $latitude,
                $longitude,
                $gpsAccuracyMeters,
                $challengeNonce,
                $deviceId,
                $deviceMetadata,
                $storagePath,
                $checksum,
            ): OvertimeRecord {
                $record = OvertimeRecord::query()
                    ->where('overtime_request_id', $overtimeRequest->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($punchType === 'START' && $record->status !== OvertimeRecordStatus::NOT_STARTED) {
                    throw new DomainException('Overtime has already been started.');
                }

                if ($punchType === 'END' && $record->status !== OvertimeRecordStatus::IN_PROGRESS) {
                    throw new DomainException('Overtime must be in progress before ending.');
                }

                $device = EmployeeDevice::query()
                    ->where('id', $deviceId)
                    ->where('employee_id', $employee->id)
                    ->first();

                if ($device === null || $device->status !== DeviceStatus::ACTIVE) {
                    throw new DomainException('Active bound device is required to record overtime.');
                }

                if (! $this->nonceService->consume($employee->id, $challengeNonce)) {
                    throw new DomainException('Invalid, expired, or already used challenge nonce.');
                }

                if (! empty($deviceMetadata['is_mock_location'])) {
                    throw new DomainException('Mock location detected.');
                }

                $overtimeRequest->loadMissing(['schedule.workLocation', 'employee.primaryWorkLocation']);
                $workLocation = $overtimeRequest->schedule?->workLocation ?? $employee->primaryWorkLocation;

                $geofenceResult = $this->geofenceValidator->validate(
                    $workLocation,
                    $latitude,
                    $longitude,
                    $gpsAccuracyMeters,
                );

                if ($geofenceResult->status === ValidationStatus::REJECTED) {
                    throw new DomainException($geofenceResult->rejectionReason ?? 'Outside geofence.');
                }

                $now = now();
                $metadata = [
                    'latitude' => $latitude,
                    'longitude' => $longitude,
                    'gps_accuracy_meters' => $gpsAccuracyMeters,
                    'calculated_distance_meters' => $geofenceResult->distanceMeters,
                    'validation_status' => $geofenceResult->status->value,
                    'storage_path' => $storagePath,
                    'checksum' => $checksum,
                    'device_metadata' => $deviceMetadata ?: null,
                ];

                if ($punchType === 'START') {
                    $record->update([
                        'actual_start_at' => $now,
                        'start_device_id' => $device->id,
                        'start_evidence_metadata' => $metadata,
                        'status' => OvertimeRecordStatus::IN_PROGRESS,
                    ]);
                } else {
                    $actualMinutes = max(
                        0,
                        (int) CarbonImmutable::instance($record->actual_start_at)->diffInMinutes($now),
                    );

                    $record->update([
                        'actual_end_at' => $now,
                        'end_device_id' => $device->id,
                        'end_evidence_metadata' => $metadata,
                        'actual_minutes' => $actualMinutes,
                        'status' => OvertimeRecordStatus::COMPLETED,
                    ]);
                }

                $device->update(['last_used_at' => $now]);

                $this->auditLogger->log(
                    action: $punchType === 'START' ? 'OVERTIME_STARTED' : 'OVERTIME_ENDED',
                    entityType: OvertimeRecord::class,
                    entityId: $record->id,
                    beforeValues: null,
                    afterValues: [
                        'status' => $record->status->value,
                        'actual_minutes' => $record->actual_minutes,
                    ],
                );

                return $record->refresh();
            });
        } catch (Throwable $e) {
            Storage::disk('private')->delete($storagePath);
            throw $e;
        }
    }
}
