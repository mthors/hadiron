<?php

use App\Domain\Attendance\Enums\AdjustmentStatus;
use App\Domain\Attendance\Enums\ValidationStatus;
use App\Domain\Attendance\Models\AttendanceAdjustment;
use App\Domain\Attendance\Models\AttendanceEvent;
use App\Domain\Attendance\Models\AttendanceEvidence;
use App\Domain\Employees\Models\Employee;
use App\Domain\Leave\Enums\LeaveRequestStatus;
use App\Domain\Leave\Models\LeaveRequest;
use App\Domain\Organization\Models\Company;
use App\Domain\Overtime\Enums\OvertimeRequestStatus;
use App\Domain\Overtime\Models\OvertimeRequest;
use Database\Seeders\DemoSeeder;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('private');
});

it('aborts DemoSeeder when APP_ENV is production and demo_mode is false', function () {
    app()->detectEnvironment(fn () => 'production');
    config(['hadiron.demo_mode' => false]);

    expect(fn () => app(DemoSeeder::class)->setContainer(app())->__invoke())
        ->toThrow(RuntimeException::class);
});

it('runs DemoSeeder idempotently and populates expected demo data and private evidence', function () {
    $this->seed(DemoSeeder::class);
    $this->seed(DemoSeeder::class);

    expect(Company::where('name', 'PT Nusantara Karya Mandiri')->count())->toBe(1);
    expect(Employee::count())->toBe(12);

    expect(LeaveRequest::where('status', LeaveRequestStatus::PENDING->value)->count())->toBe(2);
    expect(OvertimeRequest::where('status', OvertimeRequestStatus::PENDING->value)->count())->toBe(1);
    expect(AttendanceAdjustment::where('status', AdjustmentStatus::PENDING->value)->count())->toBe(1);

    expect(AttendanceEvent::where('validation_status', ValidationStatus::ACCEPTED_FLAGGED->value)->count())
        ->toBeGreaterThanOrEqual(2);

    $evidence = AttendanceEvidence::firstOrFail();
    expect(Storage::disk('private')->exists($evidence->storage_path))->toBeTrue();
    expect(Storage::disk('private')->exists('leave-attachments/demo/sick-note.jpg'))->toBeTrue();
});
