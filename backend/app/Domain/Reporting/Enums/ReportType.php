<?php

namespace App\Domain\Reporting\Enums;

enum ReportType: string
{
    case DAILY_ATTENDANCE = 'DAILY_ATTENDANCE';
    case MONTHLY_ATTENDANCE = 'MONTHLY_ATTENDANCE';
    case EMPLOYEE_HISTORY = 'EMPLOYEE_HISTORY';
    case DEPARTMENT_ATTENDANCE = 'DEPARTMENT_ATTENDANCE';
    case LATE_ARRIVALS = 'LATE_ARRIVALS';
    case ABSENCES = 'ABSENCES';
    case INCOMPLETE_ATTENDANCE = 'INCOMPLETE_ATTENDANCE';
    case LEAVE_REQUESTS = 'LEAVE_REQUESTS';
    case LEAVE_BALANCES = 'LEAVE_BALANCES';
    case OVERTIME_RECORDS = 'OVERTIME_RECORDS';

    public static function options(): array
    {
        return [
            self::DAILY_ATTENDANCE->value => 'Daily Attendance',
            self::MONTHLY_ATTENDANCE->value => 'Monthly Attendance',
            self::EMPLOYEE_HISTORY->value => 'Employee History',
            self::DEPARTMENT_ATTENDANCE->value => 'Department Attendance',
            self::LATE_ARRIVALS->value => 'Late Arrivals',
            self::ABSENCES->value => 'Absences',
            self::INCOMPLETE_ATTENDANCE->value => 'Incomplete Attendance',
            self::LEAVE_REQUESTS->value => 'Leave Requests',
            self::LEAVE_BALANCES->value => 'Leave Balances',
            self::OVERTIME_RECORDS->value => 'Overtime Records',
        ];
    }
}
