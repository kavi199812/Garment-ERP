<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\SyncBiometricAttendanceRequest;
use App\Services\AttendanceService;
use Illuminate\Http\JsonResponse;

class BiometricAttendanceController extends Controller
{
    public function sync(
        SyncBiometricAttendanceRequest $request,
        AttendanceService $attendanceService,
    ): JsonResponse {
        $result = $attendanceService->syncBiometricLogs($request->validated('logs'));

        activity('payroll')
            ->event('biometric_sync')
            ->withProperties([
                'synced' => $result['synced'],
                'skipped' => $result['skipped'],
                'unmatched_count' => count($result['unmatched_biometric_ids']),
                'ip_address' => $request->ip(),
                'user_agent' => substr((string) $request->userAgent(), 0, 255),
            ])
            ->log("Synced biometric attendance via API (Synced: {$result['synced']}, Skipped: {$result['skipped']})");

        return response()->json([
            'status' => 'ok',
            'synced' => $result['synced'],
            'skipped' => $result['skipped'],
            'unmatched_biometric_ids' => $result['unmatched_biometric_ids'],
        ]);
    }
}
