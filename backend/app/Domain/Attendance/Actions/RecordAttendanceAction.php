<?php

namespace App\Domain\Attendance\Actions;

use App\Domain\Attendance\Enums\AttendanceEventType;
use App\Domain\Attendance\Enums\AttendanceSource;
use App\Domain\Attendance\Enums\ValidationStatus;
use App\Domain\Attendance\Models\AttendanceEvent;
use App\Domain\Attendance\Models\AttendanceEvidence;
use App\Domain\Attendance\Models\AttendanceRecord;
use App\Domain\Attendance\Services\AttendanceNonceService;
use App\Domain\Attendance\Services\GeofenceValidatorService;
use App\Domain\Notifications\Notifications\AttendanceRecordedNotification;
use App\Domain\Employees\Enums\DeviceStatus;
use App\Domain\Employees\Models\Employee;
use App\Domain\Employees\Models\EmployeeDevice;
use App\Domain\Scheduling\Enums\ScheduleStatus;
use App\Domain\Scheduling\Models\EmployeeSchedule;
use Carbon\CarbonImmutable;
use DomainException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

class RecordAttendanceAction
{
    private const MAX_SELFIE_BYTES = 2097152; // 2 MB

    private const ALLOWED_MIME_TYPES = [
        'image/jpeg',
        'image/png',
        'image/webp',
    ];

    private const MAX_TRAVEL_SPEED_KMH = 120.0;

    public function __construct(
        private readonly GeofenceValidatorService $geofenceValidator,
        private readonly AttendanceNonceService $nonceService,
        private readonly RecalculateAttendanceRecordAction $recalculateAction,
    ) {}

    /**
     * @param  array<string, mixed>  $deviceMetadata
     * @return array{event: AttendanceEvent, record: ?AttendanceRecord, idempotent_replay: bool}
     */
    public function execute(
        Employee $employee,
        AttendanceEventType $eventType,
        UploadedFile $selfie,
        float $latitude,
        float $longitude,
        float $gpsAccuracyMeters,
        string $idempotencyKey,
        string $challengeNonce,
        string $deviceId,
        string $scheduleId,
        ?string $clientCapturedAt = null,
        array $deviceMetadata = [],
    ): array {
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
        $storagePath = "attendance-evidence/{$employee->id}/".Str::uuid()->toString().".{$extension}";

        $stored = Storage::disk('private')->putFileAs(
            dirname($storagePath),
            $selfie,
            basename($storagePath),
        );

        if ($stored === false) {
            throw new DomainException('Failed to store attendance evidence.');
        }

        try {
            $result = DB::transaction(function () use (
                $employee,
                $eventType,
                $latitude,
                $longitude,
                $gpsAccuracyMeters,
                $idempotencyKey,
                $challengeNonce,
                $deviceId,
                $scheduleId,
                $clientCapturedAt,
                $deviceMetadata,
                $storagePath,
                $mimeType,
                $fileSize,
                $checksum,
            ): array {
                $existingEvent = AttendanceEvent::query()
                    ->where('employee_id', $employee->id)
                    ->where('idempotency_key', $idempotencyKey)
                    ->first();

                if ($existingEvent !== null) {
                    Storage::disk('private')->delete($storagePath);

                    $record = AttendanceRecord::query()
                        ->where('employee_id', $employee->id)
                        ->where('employee_schedule_id', $existingEvent->employee_schedule_id)
                        ->first();

                    return [
                        'event' => $existingEvent,
                        'record' => $record,
                        'idempotent_replay' => true,
                    ];
                }

                $schedule = EmployeeSchedule::query()
                    ->where('id', $scheduleId)
                    ->where('employee_id', $employee->id)
                    ->lockForUpdate()
                    ->first();

                if ($schedule === null || $schedule->schedule_status !== ScheduleStatus::PUBLISHED) {
                    throw new DomainException('No published schedule found for this employee.');
                }

                $device = EmployeeDevice::query()
                    ->where('id', $deviceId)
                    ->where('employee_id', $employee->id)
                    ->first();

                if ($device === null || $device->status !== DeviceStatus::ACTIVE) {
                    throw new DomainException('Active bound device is required to record attendance.');
                }

                if (! $this->nonceService->consume($employee->id, $challengeNonce)) {
                    throw new DomainException('Invalid, expired, or already used challenge nonce.');
                }

                $acceptedStatuses = [
                    ValidationStatus::ACCEPTED->value,
                    ValidationStatus::ACCEPTED_FLAGGED->value,
                ];

                $hasClockIn = AttendanceEvent::query()
                    ->where('employee_schedule_id', $schedule->id)
                    ->where('event_type', AttendanceEventType::CLOCK_IN->value)
                    ->whereIn('validation_status', $acceptedStatuses)
                    ->exists();

                $hasClockOut = AttendanceEvent::query()
                    ->where('employee_schedule_id', $schedule->id)
                    ->where('event_type', AttendanceEventType::CLOCK_OUT->value)
                    ->whereIn('validation_status', $acceptedStatuses)
                    ->exists();

                if ($eventType === AttendanceEventType::CLOCK_IN && $hasClockIn) {
                    throw new DomainException('Employee has already clocked in for this schedule.');
                }

                if ($eventType === AttendanceEventType::CLOCK_OUT && ! $hasClockIn) {
                    throw new DomainException('Cannot clock out without an accepted clock-in for this schedule.');
                }

                if ($eventType === AttendanceEventType::CLOCK_OUT && $hasClockOut) {
                    throw new DomainException('Employee has already clocked out for this schedule.');
                }

                $schedule->loadMissing('workLocation');
                $workLocation = $schedule->workLocation;
                $serverRecordedAt = now();

                $geofenceResult = $this->geofenceValidator->validate(
                    $workLocation,
                    $latitude,
                    $longitude,
                    $gpsAccuracyMeters,
                );

                $validationStatus = $geofenceResult->status;
                $rejectionReason = $geofenceResult->rejectionReason;

                if (! empty($deviceMetadata['is_mock_location'])) {
                    $validationStatus = ValidationStatus::REJECTED;
                    $rejectionReason = 'MOCK_LOCATION_DETECTED';
                } elseif ($this->isDuplicateSelfieChecksum($employee->id, $checksum)) {
                    $validationStatus = ValidationStatus::REJECTED;
                    $rejectionReason = 'DUPLICATE_SELFIE_CHECKSUM';
                } elseif ($this->exceedsImpossibleTravelSpeed($employee->id, $latitude, $longitude, $serverRecordedAt)) {
                    $validationStatus = ValidationStatus::REJECTED;
                    $rejectionReason = 'IMPOSSIBLE_TRAVEL_SPEED';
                }

                $event = AttendanceEvent::create([
                    'employee_id' => $employee->id,
                    'employee_schedule_id' => $schedule->id,
                    'work_location_id' => $workLocation->id,
                    'device_id' => $device->id,
                    'event_type' => $eventType,
                    'source' => AttendanceSource::MOBILE,
                    'server_recorded_at' => $serverRecordedAt,
                    'client_captured_at' => $clientCapturedAt !== null ? CarbonImmutable::parse($clientCapturedAt)->utc() : null,
                    'latitude' => $latitude,
                    'longitude' => $longitude,
                    'gps_accuracy_meters' => $gpsAccuracyMeters,
                    'calculated_distance_meters' => $geofenceResult->distanceMeters,
                    'idempotency_key' => $idempotencyKey,
                    'validation_status' => $validationStatus,
                    'rejection_reason' => $rejectionReason,
                    'device_metadata' => $deviceMetadata ?: null,
                ]);

                $device->update(['last_used_at' => $serverRecordedAt]);

                $record = null;

                if ($validationStatus->isAccepted()) {
                    AttendanceEvidence::create([
                        'attendance_event_id' => $event->id,
                        'storage_path' => $storagePath,
                        'mime_type' => $mimeType,
                        'file_size' => $fileSize,
                        'checksum' => $checksum,
                        'captured_at' => $clientCapturedAt !== null ? CarbonImmutable::parse($clientCapturedAt)->utc() : $serverRecordedAt,
                    ]);

                    $record = $this->recalculateAction->execute($schedule);
                } else {
                    Storage::disk('private')->delete($storagePath);
                }

                return [
                    'event' => $event,
                    'record' => $record,
                    'idempotent_replay' => false,
                ];
            });
        } catch (Throwable $e) {
            Storage::disk('private')->delete($storagePath);
            throw $e;
        }

        if (! $result['idempotent_replay']) {
            $employee->loadMissing('user');
            $employee->user?->notify(new AttendanceRecordedNotification($result['event']));
        }

        return $result;
    }

    private function isDuplicateSelfieChecksum(string $employeeId, string $checksum): bool
    {
        return AttendanceEvidence::query()
            ->where('checksum', $checksum)
            ->whereHas('attendanceEvent', fn ($query) => $query->where('employee_id', $employeeId))
            ->exists();
    }

    private function exceedsImpossibleTravelSpeed(
        string $employeeId,
        float $latitude,
        float $longitude,
        CarbonImmutable|\DateTimeInterface $currentAt,
    ): bool {
        $priorEvent = AttendanceEvent::query()
            ->where('employee_id', $employeeId)
            ->whereIn('validation_status', [
                ValidationStatus::ACCEPTED->value,
                ValidationStatus::ACCEPTED_FLAGGED->value,
            ])
            ->whereNotNull('latitude')
            ->whereNotNull('longitude')
            ->orderByDesc('server_recorded_at')
            ->first();

        if ($priorEvent === null) {
            return false;
        }

        $distanceMeters = $this->geofenceValidator->haversineDistanceMeters(
            (float) $priorEvent->latitude,
            (float) $priorEvent->longitude,
            $latitude,
            $longitude,
        );

        $elapsedSeconds = max(1, CarbonImmutable::instance($priorEvent->server_recorded_at)->diffInSeconds($currentAt));
        $speedKmh = ($distanceMeters / 1000.0) / ($elapsedSeconds / 3600.0);

        return $speedKmh > self::MAX_TRAVEL_SPEED_KMH;
    }
}
