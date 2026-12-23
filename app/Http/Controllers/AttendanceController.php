<?php

namespace App\Http\Controllers;

use App\Enums\AttendanceStatus;
use App\Http\Requests\ImportAttendanceCsvRequest;
use App\Http\Requests\SaveDailyAttendanceRequest;
use App\Models\Attendance;
use App\Models\Employee;
use App\Services\AttendanceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AttendanceController extends Controller
{
    public function index(Request $request): View
    {
        $date = (string) ($request->string('date')->toString() ?: today()->toDateString());

        $employees = Employee::active()
            ->with('role:id,name')
            ->orderBy('name')
            ->get(['id', 'employee_code', 'biometric_id', 'name', 'employee_role_id']);

        $records = Attendance::query()
            ->whereDate('attendance_date', $date)
            ->get()
            ->keyBy('employee_id');

        $statuses = AttendanceStatus::options();

        $summary = [
            'total' => $employees->count(),
            'present' => $records->where('status', AttendanceStatus::Present)->count(),
            'half_day' => $records->where('status', AttendanceStatus::HalfDay)->count(),
            'absent' => $records->where('status', AttendanceStatus::Absent)->count(),
            'leaves' => $records->whereIn('status', [AttendanceStatus::PaidLeave, AttendanceStatus::UnpaidLeave])->count(),
        ];

        return view('attendance.index', compact('date', 'employees', 'records', 'statuses', 'summary'));
    }

    public function store(SaveDailyAttendanceRequest $request, AttendanceService $attendanceService): RedirectResponse
    {
        $data = $request->validated();
        $saved = $attendanceService->saveDailySheet($data['attendance_date'], $data['entries']);

        return redirect()
            ->route('attendance.index', ['date' => $data['attendance_date']])
            ->with('success', "Saved attendance for {$saved} employee(s) on {$data['attendance_date']}.");
    }

    public function import(ImportAttendanceCsvRequest $request, AttendanceService $attendanceService): RedirectResponse
    {
        $report = $attendanceService->importCsv($request->file('csv_file'));

        activity('payroll')
            ->event('csv_import')
            ->withProperties([
                'imported' => $report['imported'],
                'skipped' => $report['skipped'],
                'unmatched_count' => count($report['unmatched_biometric_ids']),
                'ip_address' => $request->ip(),
            ])
            ->log("Imported biometric attendance CSV (Imported: {$report['imported']}, Skipped: {$report['skipped']})");

        return back()
            ->with('import_report', $report)
            ->with('success', "CSV import complete: {$report['imported']} imported, {$report['skipped']} skipped.");
    }
}
