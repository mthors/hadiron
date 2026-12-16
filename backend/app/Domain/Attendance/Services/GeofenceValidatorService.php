<?php

namespace App\Domain\Attendance\Services;

use App\Domain\Attendance\Enums\ValidationStatus;
use App\Domain\Organization\Models\WorkLocation;

class GeofenceValidatorService
{
    private const EARTH_RADIUS_METERS = 6371000.0;

    public function haversineDistanceMeters(
        float $lat1,
        float $lon1,
        float $lat2,
        float $lon2,
    ): float {
        $lat1Rad = deg2rad($lat1);
        $lon1Rad = deg2rad($lon1);
        $lat2Rad = deg2rad($lat2);
        $lon2Rad = deg2rad($lon2);

        $deltaLat = $lat2Rad - $lat1Rad;
        $deltaLon = $lon2Rad - $lon1Rad;

        $a = sin($deltaLat / 2) ** 2
            + cos($lat1Rad) * cos($lat2Rad) * (sin($deltaLon / 2) ** 2);

        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));

        return round(self::EARTH_RADIUS_METERS * $c, 2);
    }

    public function validate(
        WorkLocation $location,
        float $latitude,
        float $longitude,
        float $gpsAccuracyMeters,
    ): GeofenceValidationResult {
        $distance = $this->haversineDistanceMeters(
            $latitude,
            $longitude,
            (float) $location->latitude,
            (float) $location->longitude,
        );

        if (
            ($distance + $gpsAccuracyMeters) <= $location->geofence_radius_meters
            && $gpsAccuracyMeters <= $location->maximum_gps_accuracy_meters
        ) {
            return new GeofenceValidationResult(
                status: ValidationStatus::ACCEPTED,
                distanceMeters: $distance,
            );
        }

        if (
            $location->allow_low_accuracy_flag
            && $gpsAccuracyMeters > $location->maximum_gps_accuracy_meters
            && $gpsAccuracyMeters <= $location->flagged_accuracy_ceiling_meters
            && $distance <= $location->geofence_radius_meters
        ) {
            return new GeofenceValidationResult(
                status: ValidationStatus::ACCEPTED_FLAGGED,
                distanceMeters: $distance,
                rejectionReason: 'LOW_GPS_ACCURACY_FLAGGED',
            );
        }

        if ($gpsAccuracyMeters > $location->maximum_gps_accuracy_meters) {
            return new GeofenceValidationResult(
                status: ValidationStatus::REJECTED,
                distanceMeters: $distance,
                rejectionReason: 'GPS_ACCURACY_TOO_LOW',
            );
        }

        return new GeofenceValidationResult(
            status: ValidationStatus::REJECTED,
            distanceMeters: $distance,
            rejectionReason: 'OUTSIDE_GEOFENCE',
        );
    }
}
