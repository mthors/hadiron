<?php

use App\Http\Controllers\Api\V1\AttendanceController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\DeviceController;
use App\Http\Controllers\Api\V1\EmployeeController;
use App\Http\Controllers\Api\V1\EvidenceController;
use App\Http\Controllers\Api\V1\LeaveController;
use App\Http\Controllers\Api\V1\NotificationController;
use App\Http\Controllers\Api\V1\OvertimeController;
use App\Http\Controllers\Api\V1\ServerInfoController;
use App\Http\Controllers\HealthController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->name('api.v1.')->group(function () {
    Route::get('/health', HealthController::class)->name('health');
    Route::get('/server-info', ServerInfoController::class)
        ->middleware('throttle:server-info')
        ->name('server-info');

    Route::post('/auth/login', [AuthController::class, 'login'])
        ->middleware('throttle:login')
        ->name('auth.login');

    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/auth/logout', [AuthController::class, 'logout'])->name('auth.logout');
        Route::get('/auth/me', [AuthController::class, 'me'])->name('auth.me');

        Route::get('/devices', [DeviceController::class, 'index'])->name('devices.index');
        Route::post('/devices/register', [DeviceController::class, 'register'])->name('devices.register');
        Route::post('/devices/{device}/fcm-token', [DeviceController::class, 'updateFcmToken'])->name('devices.fcm-token');
        Route::delete('/devices/{id}', [DeviceController::class, 'destroy'])->name('devices.destroy');

        Route::get('/attendance/today', [AttendanceController::class, 'today'])->name('attendance.today');
        Route::get('/attendance/config', [AttendanceController::class, 'config'])->name('attendance.config');
        Route::get('/attendance/history', [AttendanceController::class, 'history'])->name('attendance.history');

        Route::middleware('throttle:attendance-punch')->group(function () {
            Route::post('/attendance/clock-in', [AttendanceController::class, 'clockIn'])->name('attendance.clock-in');
            Route::post('/attendance/clock-out', [AttendanceController::class, 'clockOut'])->name('attendance.clock-out');
        });

        Route::get('/employee/profile', [EmployeeController::class, 'profile'])->name('employee.profile');
        Route::get('/employee/schedule', [EmployeeController::class, 'schedule'])->name('employee.schedule');
        Route::get('/employee/leave-balances', [LeaveController::class, 'balances'])->name('employee.leave-balances');
        Route::get('/employee/notifications', [NotificationController::class, 'index'])->name('employee.notifications.index');
        Route::post('/employee/notifications/read-all', [NotificationController::class, 'markAllAsRead'])->name('employee.notifications.read-all');
        Route::post('/employee/notifications/{id}/read', [NotificationController::class, 'markAsRead'])->name('employee.notifications.read');

        Route::get('/leave/types', [LeaveController::class, 'types'])->name('leave.types');
        Route::get('/leave/balances', [LeaveController::class, 'balances'])->name('leave.balances');
        Route::get('/leave/requests', [LeaveController::class, 'index'])->name('leave.requests.index');
        Route::post('/leave/requests', [LeaveController::class, 'store'])->name('leave.requests.store');
        Route::get('/leave/requests/{leaveRequest}', [LeaveController::class, 'show'])->name('leave.requests.show');
        Route::post('/leave/requests/{leaveRequest}/cancel', [LeaveController::class, 'cancel'])->name('leave.requests.cancel');
        Route::get('/leave/requests/{leaveRequest}/attachment', [LeaveController::class, 'attachment'])
            ->middleware('signed')
            ->name('leave.requests.attachment');

        Route::get('/overtime/requests', [OvertimeController::class, 'index'])->name('overtime.requests.index');
        Route::post('/overtime/requests', [OvertimeController::class, 'store'])->name('overtime.requests.store');
        Route::get('/overtime/requests/{overtimeRequest}', [OvertimeController::class, 'show'])->name('overtime.requests.show');
        Route::post('/overtime/requests/{overtimeRequest}/cancel', [OvertimeController::class, 'cancel'])->name('overtime.requests.cancel');

        Route::middleware('throttle:attendance-punch')->group(function () {
            Route::post('/overtime/requests/{overtimeRequest}/start', [OvertimeController::class, 'start'])->name('overtime.requests.start');
            Route::post('/overtime/requests/{overtimeRequest}/end', [OvertimeController::class, 'end'])->name('overtime.requests.end');
        });

        Route::get('/overtime/requests/{overtimeRequest}/evidence/{type}', [OvertimeController::class, 'evidence'])
            ->whereIn('type', ['start', 'end'])
            ->middleware('signed')
            ->name('overtime.requests.evidence');

        Route::get('/evidence/{evidence}/view', [EvidenceController::class, 'view'])
            ->middleware('signed')
            ->name('evidence.view');
    });
});
