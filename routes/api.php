<?php

use App\Http\Controllers\Api\BiometricAttendanceController;
use Illuminate\Support\Facades\Route;

Route::post('/attendance/sync', [BiometricAttendanceController::class, 'sync'])
    ->middleware(['biometric.token', 'throttle:60,1'])
    ->name('api.attendance.sync');
