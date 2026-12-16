<?php

namespace Database\Seeders;

use App\Domain\Attendance\Actions\RecalculateAttendanceRecordAction;
use App\Domain\Attendance\Enums\AdjustmentStatus;
use App\Domain\Attendance\Enums\AttendanceEventType;
use App\Domain\Attendance\Enums\AttendanceSource;
use App\Domain\Attendance\Enums\AttendanceStatus;
use App\Domain\Attendance\Enums\ValidationStatus;
use App\Domain\Attendance\Models\AttendanceAdjustment;
use App\Domain\Attendance\Models\AttendanceEvent;
use App\Domain\Attendance\Models\AttendanceEvidence;
use App\Domain\Attendance\Models\AttendanceRecord;
use App\Domain\Audit\Services\AuditLoggerService;
use App\Domain\Employees\Enums\DeviceStatus;
use App\Domain\Employees\Enums\EmploymentStatus;
use App\Domain\Employees\Models\Employee;
use App\Domain\Employees\Models\EmployeeDevice;
use App\Domain\Employees\Models\EmploymentRecord;
use App\Domain\Leave\Enums\LeaveRequestStatus;
use App\Domain\Leave\Models\LeaveBalance;
use App\Domain\Leave\Models\LeaveRequest;
use App\Domain\Leave\Models\LeaveType;
use App\Domain\Notifications\Notifications\AttendanceRecordedNotification;
use App\Domain\Notifications\Notifications\LeaveReviewedNotification;
use App\Domain\Notifications\Notifications\OvertimeReviewedNotification;
use App\Domain\Organization\Models\Company;
use App\Domain\Organization\Models\Department;
use App\Domain\Organization\Models\Holiday;
use App\Domain\Organization\Models\Position;
use App\Domain\Organization\Models\WorkLocation;
use App\Domain\Overtime\Enums\OvertimeRecordStatus;
use App\Domain\Overtime\Enums\OvertimeRequestStatus;
use App\Domain\Overtime\Models\OvertimeRecord;
use App\Domain\Overtime\Models\OvertimeRequest;
use App\Domain\Scheduling\Enums\ScheduleStatus;
use App\Domain\Scheduling\Models\EmployeeSchedule;
use App\Domain\Scheduling\Models\Shift;
use App\Models\User;
use Carbon\CarbonImmutable;
use Carbon\CarbonPeriod;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class DemoSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->isProduction() && ! config('hadiron.demo_mode')) {
            throw new RuntimeException('DemoSeeder cannot run in production unless HADIRON_DEMO_MODE=true.');
        }

        $this->call([
            RolesAndPermissionsSeeder::class,
            LeaveTypesSeeder::class,
        ]);

        $timezone = 'Asia/Jakarta';
        $today = CarbonImmutable::now($timezone)->startOfDay();

        // 1. Demo Login Accounts
        $adminUser = $this->seedUser('admin@hadiron.local', 'Admin Hadiron', [
            'System Administrator',
            'Company Administrator',
            'HR Administrator',
        ]);
        $adminUser->givePermissionTo(['view_employee_salary', 'manage_employee_salary']);

        $sysAdminUser = $this->seedUser('sysadmin@hadiron.local', 'SysAdmin Demo', [
            'System Administrator',
        ]);

        $supervisorUser = $this->seedUser('supervisor@hadiron.local', 'Budi Santoso', [
            'Supervisor',
        ]);

        $employeeUser = $this->seedUser('employee@hadiron.local', 'Siti Rahayu', [
            'Employee',
        ]);

        $resignedUser = $this->seedUser('resigned@hadiron.local', 'Hendra Wijaya', [
            'Employee',
        ], 'inactive');

        // 2. Company & Organization
        $company = Company::firstOrCreate(
            ['name' => 'PT Nusantara Karya Mandiri'],
            [
                'legal_name' => 'PT Nusantara Karya Mandiri',
                'business_registration_number' => 'NIB-0192837465',
                'email' => 'info@nusantarakarya.co.id',
                'phone' => '+62-31-8432100',
                'address' => 'Jl. Raya Rungkut Industri No. 45, Surabaya',
                'timezone' => $timezone,
                'locale' => 'id-ID',
                'currency' => 'IDR',
            ],
        );

        $departments = [
            'PROD' => Department::firstOrCreate(['code' => 'PROD'], ['name' => 'Produksi', 'is_active' => true]),
            'WH' => Department::firstOrCreate(['code' => 'WH'], ['name' => 'Gudang & Logistik', 'is_active' => true]),
            'HRGA' => Department::firstOrCreate(['code' => 'HRGA'], ['name' => 'HR & GA', 'is_active' => true]),
            'FIN' => Department::firstOrCreate(['code' => 'FIN'], ['name' => 'Keuangan', 'is_active' => true]),
        ];

        $positions = [
            'KP' => Position::firstOrCreate(['code' => 'KP-01'], ['name' => 'Kepala Produksi', 'is_active' => true]),
            'OP' => Position::firstOrCreate(['code' => 'OP-01'], ['name' => 'Operator Produksi', 'is_active' => true]),
            'SG' => Position::firstOrCreate(['code' => 'SG-01'], ['name' => 'Supervisor Gudang', 'is_active' => true]),
            'STG' => Position::firstOrCreate(['code' => 'STG-01'], ['name' => 'Staff Gudang', 'is_active' => true]),
            'HRS' => Position::firstOrCreate(['code' => 'HRS-01'], ['name' => 'HR Specialist', 'is_active' => true]),
            'FIN' => Position::firstOrCreate(['code' => 'FIN-01'], ['name' => 'Staff Keuangan', 'is_active' => true]),
        ];

        $pabrik = WorkLocation::firstOrCreate(
            ['name' => 'Pabrik Utama Surabaya'],
            [
                'address' => 'Jl. Raya Rungkut Industri No. 45, Surabaya',
                'latitude' => -7.2575000,
                'longitude' => 112.7521000,
                'geofence_radius_meters' => 150,
                'maximum_gps_accuracy_meters' => 30,
                'allow_low_accuracy_flag' => true,
                'flagged_accuracy_ceiling_meters' => 80,
                'is_active' => true,
            ],
        );

        $kantor = WorkLocation::firstOrCreate(
            ['name' => 'Kantor Pusat Surabaya'],
            [
                'address' => 'Jl. Basuki Rahmat No. 88, Surabaya',
                'latitude' => -7.2650000,
                'longitude' => 112.7490000,
                'geofence_radius_meters' => 100,
                'maximum_gps_accuracy_meters' => 30,
                'allow_low_accuracy_flag' => false,
                'flagged_accuracy_ceiling_meters' => 80,
                'is_active' => true,
            ],
        );

        $holidays = [
            ['2026-08-17', 'Hari Kemerdekaan RI', true, true],
            ['2026-12-25', 'Hari Natal', true, true],
            ['2027-01-01', 'Tahun Baru Masehi', true, true],
        ];
        foreach ($holidays as [$hDate, $hName, $isNat, $isRec]) {
            Holiday::firstOrCreate(
                ['company_id' => $company->id, 'holiday_date' => $hDate],
                ['name' => $hName, 'is_national' => $isNat, 'is_recurring' => $isRec],
            );
        }

        // 3. Shifts
        $shiftRegular = Shift::firstOrCreate(
            ['name' => 'Regular'],
            [
                'start_time' => '08:00:00',
                'end_time' => '17:00:00',
                'break_duration_minutes' => 60,
                'grace_period_minutes' => 15,
                'required_work_minutes' => 480,
                'applicable_weekdays' => [1, 2, 3, 4, 5],
                'is_overnight' => false,
                'is_active' => true,
            ],
        );

        $shiftPagi = Shift::firstOrCreate(
            ['name' => 'Shift Pagi'],
            [
                'start_time' => '07:00:00',
                'end_time' => '15:00:00',
                'break_duration_minutes' => 60,
                'grace_period_minutes' => 10,
                'required_work_minutes' => 420,
                'applicable_weekdays' => [1, 2, 3, 4, 5, 6],
                'is_overnight' => false,
                'is_active' => true,
            ],
        );

        $shiftMalam = Shift::firstOrCreate(
            ['name' => 'Shift Malam'],
            [
                'start_time' => '23:00:00',
                'end_time' => '07:00:00',
                'break_duration_minutes' => 60,
                'grace_period_minutes' => 10,
                'required_work_minutes' => 420,
                'applicable_weekdays' => [1, 2, 3, 4, 5],
                'is_overnight' => true,
                'is_active' => true,
            ],
        );

        // 4. 12 Realistic Indonesian Employees
        $employeeSpecs = [
            ['EMP-001', 'Budi', 'Santoso', 'supervisor@hadiron.local', '081231000001', 'PROD', 'KP', $pabrik, EmploymentStatus::ACTIVE, 12000000, $supervisorUser->id, null],
            ['EMP-002', 'Siti', 'Rahayu', 'employee@hadiron.local', '081231000002', 'PROD', 'OP', $pabrik, EmploymentStatus::ACTIVE, 5500000, $employeeUser->id, 'EMP-001'],
            ['EMP-003', 'Agus', 'Prasetyo', 'agus.prasetyo@hadiron.local', '081231000003', 'PROD', 'OP', $pabrik, EmploymentStatus::ACTIVE, 5200000, null, 'EMP-001'],
            ['EMP-004', 'Dewi', 'Lestari', 'dewi.lestari@hadiron.local', '081231000004', 'PROD', 'OP', $pabrik, EmploymentStatus::ACTIVE, 5300000, null, 'EMP-001'],
            ['EMP-005', 'Eko', 'Saputra', 'eko.saputra@hadiron.local', '081231000005', 'WH', 'SG', $pabrik, EmploymentStatus::ACTIVE, 8500000, null, null],
            ['EMP-006', 'Rina', 'Wulandari', 'rina.wulandari@hadiron.local', '081231000006', 'WH', 'STG', $pabrik, EmploymentStatus::ACTIVE, 4800000, null, 'EMP-005'],
            ['EMP-007', 'Fajar', 'Nugroho', 'fajar.nugroho@hadiron.local', '081231000007', 'WH', 'STG', $pabrik, EmploymentStatus::ACTIVE, 4700000, null, 'EMP-005'],
            ['EMP-008', 'Putri', 'Maharani', 'putri.maharani@hadiron.local', '081231000008', 'HRGA', 'HRS', $kantor, EmploymentStatus::ACTIVE, 7500000, null, null],
            ['EMP-009', 'Dimas', 'Kurniawan', 'dimas.kurniawan@hadiron.local', '081231000009', 'FIN', 'FIN', $kantor, EmploymentStatus::ACTIVE, 7200000, null, null],
            ['EMP-010', 'Nurul', 'Hidayah', 'nurul.hidayah@hadiron.local', '081231000010', 'FIN', 'FIN', $kantor, EmploymentStatus::ACTIVE, 7000000, null, null],
            ['EMP-011', 'Rizky', 'Ramadhan', 'rizky.ramadhan@hadiron.local', '081231000011', 'PROD', 'OP', $pabrik, EmploymentStatus::PROBATION, 4500000, null, 'EMP-001'],
            ['EMP-012', 'Hendra', 'Wijaya', 'resigned@hadiron.local', '081231000012', 'WH', 'STG', $pabrik, EmploymentStatus::RESIGNED, 4600000, $resignedUser->id, 'EMP-005'],
        ];

        $employees = [];
        $devices = [];

        foreach ($employeeSpecs as [$empNo, $first, $last, $email, $phone, $deptKey, $posKey, $loc, $status, $salary, $userId, $supNo]) {
            $employee = Employee::firstOrCreate(
                ['employee_number' => $empNo],
                [
                    'user_id' => $userId,
                    'first_name' => $first,
                    'last_name' => $last,
                    'email' => $email,
                    'phone' => $phone,
                    'department_id' => $departments[$deptKey]->id,
                    'position_id' => $positions[$posKey]->id,
                    'supervisor_employee_id' => $supNo !== null ? ($employees[$supNo]->id ?? null) : null,
                    'primary_work_location_id' => $loc->id,
                    'employment_status' => $status,
                    'hire_date' => '2025-02-01',
                    'termination_date' => $status === EmploymentStatus::RESIGNED ? $today->subDays(5)->toDateString() : null,
                ],
            );
            $employees[$empNo] = $employee;

            EmploymentRecord::firstOrCreate(
                ['employee_id' => $employee->id, 'contract_number' => "PKWTT-{$empNo}"],
                [
                    'employment_type' => $status === EmploymentStatus::PROBATION ? 'PROBATION' : 'PERMANENT',
                    'start_date' => '2025-02-01',
                    'basic_salary' => $salary,
                    'status' => $status === EmploymentStatus::RESIGNED ? 'TERMINATED' : 'ACTIVE',
                ],
            );

            $deviceStatus = $status === EmploymentStatus::RESIGNED ? DeviceStatus::REVOKED : DeviceStatus::ACTIVE;
            $devices[$empNo] = EmployeeDevice::firstOrCreate(
                ['employee_id' => $employee->id, 'device_identifier' => "demo-device-{$empNo}"],
                [
                    'platform' => 'android',
                    'device_name' => "Samsung Galaxy ({$empNo})",
                    'status' => $deviceStatus,
                    'registered_at' => now()->subDays(30),
                    'approved_by' => $adminUser->id,
                    'approved_at' => now()->subDays(30),
                    'revoked_at' => $deviceStatus === DeviceStatus::REVOKED ? now()->subDays(5) : null,
                ],
            );
        }

        // Assign Budi Santoso as Produksi department supervisor
        $departments['PROD']->update(['supervisor_employee_id' => $employees['EMP-001']->id]);

        // Add 1 PENDING_APPROVAL device for EMP-003 so approval workflow is visible
        EmployeeDevice::firstOrCreate(
            ['employee_id' => $employees['EMP-003']->id, 'device_identifier' => 'demo-device-EMP-003-new'],
            [
                'platform' => 'ios',
                'device_name' => 'iPhone 15 (Agus Baru)',
                'status' => DeviceStatus::PENDING_APPROVAL,
                'registered_at' => now()->subHours(3),
            ],
        );

        // 5. Generate Placeholder JPEG Evidence on private disk
        $evidenceFiles = $this->ensureDemoEvidenceImages();

        // 6. Generate Schedules (past 7 working days through today + next 5 working days)
        $holidayDates = Holiday::query()->pluck('holiday_date')->map(fn ($d) => $d->toDateString())->all();
        $activeEmployees = collect($employees)->filter(fn (Employee $e) => $e->employment_status !== EmploymentStatus::RESIGNED);

        $pastWorkingDays = [];
        $cursor = $today->subDay();
        while (count($pastWorkingDays) < 7) {
            if (! $cursor->isWeekend() && ! in_array($cursor->toDateString(), $holidayDates, true)) {
                $pastWorkingDays[] = $cursor;
            }
            $cursor = $cursor->subDay();
        }
        $pastWorkingDays = array_reverse($pastWorkingDays);

        $futureWorkingDays = [];
        $cursor = $today->addDay();
        while (count($futureWorkingDays) < 5) {
            if (! $cursor->isWeekend() && ! in_array($cursor->toDateString(), $holidayDates, true)) {
                $futureWorkingDays[] = $cursor;
            }
            $cursor = $cursor->addDay();
        }

        $allScheduleDates = array_merge($pastWorkingDays, [$today], $futureWorkingDays);
        $schedulesByEmpDate = [];

        foreach ($activeEmployees as $empNo => $employee) {
            $shift = match ($empNo) {
                'EMP-004' => $shiftMalam,
                'EMP-002', 'EMP-003', 'EMP-011' => $shiftPagi,
                default => $shiftRegular,
            };

            foreach ($allScheduleDates as $date) {
                $dateStr = $date->toDateString();
                $schedule = EmployeeSchedule::firstOrCreate(
                    ['employee_id' => $employee->id, 'work_date' => $dateStr],
                    [
                        'shift_id' => $shift->id,
                        'work_location_id' => $employee->primary_work_location_id,
                        'schedule_status' => ScheduleStatus::PUBLISHED,
                        'version' => 1,
                        'published_at' => now()->subDays(10),
                        'created_by' => $adminUser->id,
                    ],
                );
                $schedulesByEmpDate[$empNo][$dateStr] = $schedule;
            }
        }

        // 7. Attendance Events & Records (past 7 working days + today)
        $recalc = app(RecalculateAttendanceRecordAction::class);
        $yesterday = $pastWorkingDays[count($pastWorkingDays) - 1];
        $twoDaysAgo = $pastWorkingDays[count($pastWorkingDays) - 2];

        foreach ($pastWorkingDays as $dayIndex => $date) {
            $dateStr = $date->toDateString();

            foreach ($activeEmployees as $empNo => $employee) {
                $schedule = $schedulesByEmpDate[$empNo][$dateStr];
                $shift = $schedule->shift;
                $loc = $employee->primaryWorkLocation;

                // Overnight shift pair for EMP-004 on yesterday
                if ($empNo === 'EMP-004' && $dateStr === $yesterday->toDateString()) {
                    $this->seedPunch($employee, $schedule, $devices[$empNo], $loc, AttendanceEventType::CLOCK_IN, CarbonImmutable::parse("{$dateStr} 23:02:00", $timezone)->utc(), ValidationStatus::ACCEPTED, null, 12.0, $evidenceFiles[0], "demo-{$empNo}-{$dateStr}-in");
                    $this->seedPunch($employee, $schedule, $devices[$empNo], $loc, AttendanceEventType::CLOCK_OUT, CarbonImmutable::parse($date->addDay()->toDateString().' 07:05:00', $timezone)->utc(), ValidationStatus::ACCEPTED, null, 12.0, $evidenceFiles[1], "demo-{$empNo}-{$dateStr}-out");
                    $recalc->execute($schedule);

                    continue;
                }

                // Yesterday incomplete for EMP-007
                if ($empNo === 'EMP-007' && $dateStr === $yesterday->toDateString()) {
                    $this->seedPunch($employee, $schedule, $devices[$empNo], $loc, AttendanceEventType::CLOCK_IN, CarbonImmutable::parse("{$dateStr} 08:05:00", $timezone)->utc(), ValidationStatus::ACCEPTED, null, 15.0, $evidenceFiles[2], "demo-{$empNo}-{$dateStr}-in");
                    $recalc->execute($schedule);

                    continue;
                }

                // HR_MANUAL punch for EMP-006 on twoDaysAgo
                if ($empNo === 'EMP-006' && $dateStr === $twoDaysAgo->toDateString()) {
                    $this->seedPunch($employee, $schedule, $devices[$empNo], $loc, AttendanceEventType::CLOCK_IN, CarbonImmutable::parse("{$dateStr} 08:00:00", $timezone)->utc(), ValidationStatus::ACCEPTED, null, 10.0, $evidenceFiles[0], "demo-{$empNo}-{$dateStr}-in");
                    AttendanceEvent::firstOrCreate(
                        ['employee_id' => $employee->id, 'idempotency_key' => "demo-{$empNo}-{$dateStr}-manual-out"],
                        [
                            'employee_schedule_id' => $schedule->id,
                            'work_location_id' => $loc->id,
                            'event_type' => AttendanceEventType::CLOCK_OUT,
                            'source' => AttendanceSource::HR_MANUAL,
                            'server_recorded_at' => CarbonImmutable::parse("{$dateStr} 17:05:00", $timezone)->utc(),
                            'validation_status' => ValidationStatus::ACCEPTED,
                            'recorded_by_user_id' => $adminUser->id,
                            'notes' => 'Baterai ponsel habis saat pulang',
                        ],
                    );
                    $recalc->execute($schedule);

                    continue;
                }

                // Standard mix: some LATE, some EARLY_DEPARTURE, mostly PRESENT
                $inOffsetMinutes = ($empNo === 'EMP-003' && $dayIndex % 2 === 0) ? 35 : 2;
                $outOffsetMinutes = ($empNo === 'EMP-009' && $dayIndex === 1) ? -25 : 5;

                $inLocal = CarbonImmutable::parse("{$dateStr} {$shift->start_time}", $timezone)->addMinutes($inOffsetMinutes);
                $outLocal = CarbonImmutable::parse("{$dateStr} {$shift->end_time}", $timezone)->addMinutes($outOffsetMinutes);
                if ($shift->is_overnight) {
                    $outLocal = $outLocal->addDay();
                }

                $this->seedPunch($employee, $schedule, $devices[$empNo], $loc, AttendanceEventType::CLOCK_IN, $inLocal->utc(), ValidationStatus::ACCEPTED, null, 14.0, $evidenceFiles[$dayIndex % 4], "demo-{$empNo}-{$dateStr}-in");
                $this->seedPunch($employee, $schedule, $devices[$empNo], $loc, AttendanceEventType::CLOCK_OUT, $outLocal->utc(), ValidationStatus::ACCEPTED, null, 14.0, $evidenceFiles[($dayIndex + 1) % 4], "demo-{$empNo}-{$dateStr}-out");
                $recalc->execute($schedule);
            }
        }

        // Today's events: 2 ACCEPTED_FLAGGED at Pabrik Utama Surabaya, 1 REJECTED, and INCOMPLETE for today
        $todayStr = $today->toDateString();
        $this->seedPunch($employees['EMP-002'], $schedulesByEmpDate['EMP-002'][$todayStr], $devices['EMP-002'], $pabrik, AttendanceEventType::CLOCK_IN, CarbonImmutable::parse("{$todayStr} 07:02:00", $timezone)->utc(), ValidationStatus::ACCEPTED_FLAGGED, 'LOW_GPS_ACCURACY_FLAGGED', 55.0, $evidenceFiles[0], "demo-EMP-002-{$todayStr}-in");
        $recalc->execute($schedulesByEmpDate['EMP-002'][$todayStr]);

        $this->seedPunch($employees['EMP-003'], $schedulesByEmpDate['EMP-003'][$todayStr], $devices['EMP-003'], $pabrik, AttendanceEventType::CLOCK_IN, CarbonImmutable::parse("{$todayStr} 07:25:00", $timezone)->utc(), ValidationStatus::ACCEPTED_FLAGGED, 'LOW_GPS_ACCURACY_FLAGGED', 58.0, $evidenceFiles[1], "demo-EMP-003-{$todayStr}-in");
        $recalc->execute($schedulesByEmpDate['EMP-003'][$todayStr]);

        // 1 REJECTED event (outside geofence, 420m)
        AttendanceEvent::firstOrCreate(
            ['employee_id' => $employees['EMP-008']->id, 'idempotency_key' => "demo-EMP-008-{$todayStr}-rejected"],
            [
                'employee_schedule_id' => $schedulesByEmpDate['EMP-008'][$todayStr]->id,
                'work_location_id' => $kantor->id,
                'device_id' => $devices['EMP-008']->id,
                'event_type' => AttendanceEventType::CLOCK_IN,
                'source' => AttendanceSource::MOBILE,
                'server_recorded_at' => CarbonImmutable::parse("{$todayStr} 07:55:00", $timezone)->utc(),
                'latitude' => -7.2690000,
                'longitude' => 112.7490000,
                'gps_accuracy_meters' => 12.0,
                'calculated_distance_meters' => 420.0,
                'validation_status' => ValidationStatus::REJECTED,
                'rejection_reason' => 'OUTSIDE_GEOFENCE',
            ],
        );

        // 8. Leave Balances & Leave Requests (2 PENDING, 1 APPROVED, 1 REJECTED)
        $annualType = LeaveType::where('code', 'ANNUAL')->firstOrFail();
        $sickType = LeaveType::where('code', 'SICK')->firstOrFail();
        $year = $today->year;

        foreach ($activeEmployees as $employee) {
            LeaveBalance::firstOrCreate(
                ['employee_id' => $employee->id, 'leave_type_id' => $annualType->id, 'effective_year' => $year],
                ['entitlement_days' => 12, 'used_days' => 0, 'available_days' => 12],
            );
        }

        $attachmentPath = 'leave-attachments/demo/sick-note.jpg';
        if (! Storage::disk('private')->exists($attachmentPath)) {
            Storage::disk('private')->put($attachmentPath, Storage::disk('private')->get($evidenceFiles[3]['path']));
        }

        // 2 PENDING
        LeaveRequest::firstOrCreate(
            ['employee_id' => $employees['EMP-002']->id, 'start_date' => $futureWorkingDays[0]->toDateString()],
            [
                'leave_type_id' => $annualType->id,
                'end_date' => $futureWorkingDays[1]->toDateString(),
                'requested_days' => 2,
                'reason' => 'Acara keluarga di luar kota',
                'status' => LeaveRequestStatus::PENDING,
                'submitted_at' => now()->subHours(5),
            ],
        );

        LeaveRequest::firstOrCreate(
            ['employee_id' => $employees['EMP-006']->id, 'start_date' => $todayStr],
            [
                'leave_type_id' => $sickType->id,
                'end_date' => $todayStr,
                'requested_days' => 1,
                'reason' => 'Demam tinggi (surat dokter terlampir)',
                'attachment_path' => $attachmentPath,
                'status' => LeaveRequestStatus::PENDING,
                'submitted_at' => now()->subHours(2),
            ],
        );

        // 1 APPROVED (deduct 1 day and mark ON_LEAVE)
        $approvedLeaveDate = $pastWorkingDays[0]->toDateString();
        $approvedLeave = LeaveRequest::firstOrCreate(
            ['employee_id' => $employees['EMP-010']->id, 'start_date' => $approvedLeaveDate],
            [
                'leave_type_id' => $annualType->id,
                'end_date' => $approvedLeaveDate,
                'requested_days' => 1,
                'reason' => 'Keperluan pribadi',
                'status' => LeaveRequestStatus::APPROVED,
                'submitted_at' => now()->subDays(8),
            ],
        );
        LeaveBalance::where('employee_id', $employees['EMP-010']->id)
            ->where('leave_type_id', $annualType->id)
            ->where('effective_year', $year)
            ->update(['used_days' => 1, 'available_days' => 11]);
        AttendanceRecord::where('employee_id', $employees['EMP-010']->id)
            ->where('work_date', $approvedLeaveDate)
            ->update(['attendance_status' => AttendanceStatus::ON_LEAVE]);

        // 1 REJECTED
        LeaveRequest::firstOrCreate(
            ['employee_id' => $employees['EMP-009']->id, 'start_date' => $futureWorkingDays[2]->toDateString()],
            [
                'leave_type_id' => $annualType->id,
                'end_date' => $futureWorkingDays[3]->toDateString(),
                'requested_days' => 2,
                'reason' => 'Cuti mendadak saat tutup buku',
                'status' => LeaveRequestStatus::REJECTED,
                'submitted_at' => now()->subDays(2),
            ],
        );

        // 9. Overtime Requests (1 PENDING, 1 APPROVED+COMPLETED, 1 APPROVED+VERIFIED)
        OvertimeRequest::firstOrCreate(
            ['employee_id' => $employees['EMP-002']->id, 'reason' => 'Persiapan target produksi mingguan'],
            [
                'employee_schedule_id' => $schedulesByEmpDate['EMP-002'][$todayStr]->id,
                'requested_start_at' => CarbonImmutable::parse("{$todayStr} 15:30:00", $timezone)->utc(),
                'requested_end_at' => CarbonImmutable::parse("{$todayStr} 17:30:00", $timezone)->utc(),
                'requested_minutes' => 120,
                'status' => OvertimeRequestStatus::PENDING,
                'submitted_at' => now()->subHours(4),
            ],
        );

        $otCompleted = OvertimeRequest::firstOrCreate(
            ['employee_id' => $employees['EMP-003']->id, 'reason' => 'Perawatan mesin line 2'],
            [
                'employee_schedule_id' => $schedulesByEmpDate['EMP-003'][$yesterday->toDateString()]->id,
                'requested_start_at' => CarbonImmutable::parse($yesterday->toDateString().' 15:30:00', $timezone)->utc(),
                'requested_end_at' => CarbonImmutable::parse($yesterday->toDateString().' 17:30:00', $timezone)->utc(),
                'requested_minutes' => 120,
                'status' => OvertimeRequestStatus::APPROVED,
                'submitted_at' => now()->subDays(2),
            ],
        );
        OvertimeRecord::firstOrCreate(
            ['overtime_request_id' => $otCompleted->id],
            [
                'actual_start_at' => CarbonImmutable::parse($yesterday->toDateString().' 15:32:00', $timezone)->utc(),
                'actual_end_at' => CarbonImmutable::parse($yesterday->toDateString().' 17:20:00', $timezone)->utc(),
                'start_device_id' => $devices['EMP-003']->id,
                'end_device_id' => $devices['EMP-003']->id,
                'actual_minutes' => 108,
                'status' => OvertimeRecordStatus::COMPLETED,
            ],
        );

        $otVerified = OvertimeRequest::firstOrCreate(
            ['employee_id' => $employees['EMP-006']->id, 'reason' => 'Stock opname gudang bulanan'],
            [
                'employee_schedule_id' => $schedulesByEmpDate['EMP-006'][$twoDaysAgo->toDateString()]->id,
                'requested_start_at' => CarbonImmutable::parse($twoDaysAgo->toDateString().' 17:30:00', $timezone)->utc(),
                'requested_end_at' => CarbonImmutable::parse($twoDaysAgo->toDateString().' 19:30:00', $timezone)->utc(),
                'requested_minutes' => 120,
                'status' => OvertimeRequestStatus::APPROVED,
                'submitted_at' => now()->subDays(3),
            ],
        );
        OvertimeRecord::firstOrCreate(
            ['overtime_request_id' => $otVerified->id],
            [
                'actual_start_at' => CarbonImmutable::parse($twoDaysAgo->toDateString().' 17:30:00', $timezone)->utc(),
                'actual_end_at' => CarbonImmutable::parse($twoDaysAgo->toDateString().' 19:15:00', $timezone)->utc(),
                'start_device_id' => $devices['EMP-006']->id,
                'end_device_id' => $devices['EMP-006']->id,
                'actual_minutes' => 105,
                'verified_minutes' => 105,
                'verified_by' => $adminUser->id,
                'verified_at' => now()->subDay(),
                'status' => OvertimeRecordStatus::VERIFIED,
            ],
        );

        // 10. Attendance Adjustments (1 PENDING, 1 APPROVED)
        $emp7YesterdayRecord = AttendanceRecord::where('employee_id', $employees['EMP-007']->id)
            ->where('work_date', $yesterday->toDateString())
            ->first();

        if ($emp7YesterdayRecord !== null) {
            AttendanceAdjustment::firstOrCreate(
                ['attendance_record_id' => $emp7YesterdayRecord->id, 'status' => AdjustmentStatus::PENDING],
                [
                    'requested_by' => $supervisorUser->id,
                    'original_values' => [
                        'actual_clock_in_at' => $emp7YesterdayRecord->actual_clock_in_at?->toIso8601String(),
                        'actual_clock_out_at' => null,
                        'attendance_status' => AttendanceStatus::INCOMPLETE->value,
                    ],
                    'proposed_values' => [
                        'actual_clock_out_at' => CarbonImmutable::parse($yesterday->toDateString().' 17:00:00', $timezone)->utc()->toIso8601String(),
                        'attendance_status' => AttendanceStatus::PRESENT->value,
                    ],
                    'reason' => 'Karyawan lupa melakukan clock-out saat shift berakhir',
                ],
            );
        }

        $emp3PastRecord = AttendanceRecord::where('employee_id', $employees['EMP-003']->id)
            ->where('work_date', $pastWorkingDays[0]->toDateString())
            ->first();

        if ($emp3PastRecord !== null) {
            AttendanceAdjustment::firstOrCreate(
                ['attendance_record_id' => $emp3PastRecord->id, 'status' => AdjustmentStatus::APPROVED],
                [
                    'requested_by' => $supervisorUser->id,
                    'reviewed_by' => $adminUser->id,
                    'original_values' => ['attendance_status' => AttendanceStatus::LATE->value],
                    'proposed_values' => ['attendance_status' => AttendanceStatus::PRESENT->value],
                    'reason' => 'Penugasan luar pabrik sebelum jam masuk',
                    'reviewed_at' => now()->subDays(4),
                ],
            );
        }

        // 11. Sample Audit Logs (including basic_salary update for [RESTRICTED] demo)
        $auditLogger = app(AuditLoggerService::class);
        if (\App\Domain\Audit\Models\AuditLog::where('action', 'DEMO_SALARY_ADJUSTED')->doesntExist()) {
            $emp2Record = EmploymentRecord::where('employee_id', $employees['EMP-002']->id)->first();
            $auditLogger->log(
                action: 'DEMO_SALARY_ADJUSTED',
                entityType: EmploymentRecord::class,
                entityId: $emp2Record->id,
                beforeValues: ['basic_salary' => 5000000],
                afterValues: ['basic_salary' => 5500000],
                actor: $adminUser,
            );
            $auditLogger->log('DEMO_COMPANY_CONFIGURED', Company::class, $company->id, null, ['name' => $company->name], $adminUser);
            $auditLogger->log('DEMO_SHIFT_CREATED', Shift::class, $shiftMalam->id, null, ['name' => $shiftMalam->name], $adminUser);
            $auditLogger->log('DEMO_LEAVE_APPROVED', LeaveRequest::class, $approvedLeave->id, ['status' => 'PENDING'], ['status' => 'APPROVED'], $adminUser);
            $auditLogger->log('DEMO_OVERTIME_VERIFIED', OvertimeRequest::class, $otVerified->id, ['verified_minutes' => null], ['verified_minutes' => 105], $adminUser);
            $auditLogger->log('DEMO_DEVICE_REVOKED', EmployeeDevice::class, $devices['EMP-012']->id, ['status' => 'ACTIVE'], ['status' => 'REVOKED'], $adminUser);
        }

        // 12. Sample Database Notifications for employee@hadiron.local
        if ($employeeUser->notifications()->count() === 0) {
            $todayEvent = AttendanceEvent::where('employee_id', $employees['EMP-002']->id)
                ->where('idempotency_key', "demo-EMP-002-{$todayStr}-in")
                ->first();
            if ($todayEvent !== null) {
                $employeeUser->notify(new AttendanceRecordedNotification($todayEvent));
            }
            $employeeUser->notify(new LeaveReviewedNotification($approvedLeave));
            $employeeUser->notify(new OvertimeReviewedNotification($otVerified));
        }
    }

    /**
     * @param  array<int, string>  $roles
     */
    private function seedUser(string $email, string $name, array $roles, string $status = 'active'): User
    {
        $user = User::firstOrCreate(
            ['email' => $email],
            [
                'name' => $name,
                'password' => Hash::make('demo1234'),
                'status' => $status,
                'email_verified_at' => now(),
            ],
        );

        $user->syncRoles($roles);

        return $user;
    }

    /**
     * @return array<int, array{path: string, size: int, checksum: string}>
     */
    private function ensureDemoEvidenceImages(): array
    {
        $colors = [
            [45, 110, 175],
            [60, 145, 95],
            [180, 105, 50],
            [125, 75, 160],
        ];

        $files = [];
        foreach ($colors as $index => [$r, $g, $b]) {
            $num = $index + 1;
            $path = "attendance/demo/demo-selfie-{$num}.jpg";

            if (! Storage::disk('private')->exists($path)) {
                $img = imagecreatetruecolor(160, 160);
                $bg = imagecolorallocate($img, $r, $g, $b);
                $fg = imagecolorallocate($img, 255, 255, 255);
                imagefill($img, 0, 0, $bg);
                imagestring($img, 5, 45, 72, "EMP-0{$num}", $fg);
                ob_start();
                imagejpeg($img, null, 80);
                $bytes = ob_get_clean();
                imagedestroy($img);
                Storage::disk('private')->put($path, $bytes);
            } else {
                $bytes = Storage::disk('private')->get($path);
            }

            $files[] = [
                'path' => $path,
                'size' => strlen($bytes),
                'checksum' => hash('sha256', $bytes),
            ];
        }

        return $files;
    }

    /**
     * @param  array{path: string, size: int, checksum: string}  $evidenceFile
     */
    private function seedPunch(
        Employee $employee,
        EmployeeSchedule $schedule,
        EmployeeDevice $device,
        WorkLocation $location,
        AttendanceEventType $type,
        CarbonImmutable $recordedAtUtc,
        ValidationStatus $status,
        ?string $reason,
        float $accuracy,
        array $evidenceFile,
        string $idempotencyKey,
    ): void {
        $event = AttendanceEvent::firstOrCreate(
            ['employee_id' => $employee->id, 'idempotency_key' => $idempotencyKey],
            [
                'employee_schedule_id' => $schedule->id,
                'work_location_id' => $location->id,
                'device_id' => $device->id,
                'event_type' => $type,
                'source' => AttendanceSource::MOBILE,
                'server_recorded_at' => $recordedAtUtc,
                'latitude' => $location->latitude,
                'longitude' => $location->longitude,
                'gps_accuracy_meters' => $accuracy,
                'calculated_distance_meters' => 12.5,
                'validation_status' => $status,
                'rejection_reason' => $reason,
            ],
        );

        AttendanceEvidence::firstOrCreate(
            ['attendance_event_id' => $event->id],
            [
                'storage_path' => $evidenceFile['path'],
                'mime_type' => 'image/jpeg',
                'file_size' => $evidenceFile['size'],
                'checksum' => $evidenceFile['checksum'],
                'captured_at' => $recordedAtUtc,
            ],
        );
    }
}
