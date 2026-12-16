<?php

namespace App\Domain\Attendance\Services;

use App\Domain\Attendance\Enums\ValidationStatus;
use App\Domain\Organization\Models\WorkLocation;

readonly class GeofenceValidationResult
{
    public function __construct(
        public ValidationStatus $status,
        public float $distanceMeters,
        public ?string $rejectionReason = null,
    ) {}
}
