<?php

use App\Http\Controllers\Api\V1\AttendanceController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\DeviceController;
use App\Http\Controllers\Api\V1\EmployeeController;
use App\Http\Controllers\Api\V1\EvidenceController;
use App\Http\Controllers\Api\V1\ServerInfoController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->name('api.v1.')->group(function () {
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

        Route::get('/evidence/{evidence}/view', [EvidenceController::class, 'view'])
            ->middleware('signed')
            ->name('evidence.view');
    });
});
