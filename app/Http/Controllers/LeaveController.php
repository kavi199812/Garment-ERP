<?php

namespace App\Http\Controllers;

use App\Enums\AttendanceStatus;
use App\Http\Requests\StoreLeaveRequest;
use App\Models\Attendance;
use App\Models\Employee;
use App\Services\AttendanceService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LeaveController extends Controller
{
    public function index(Request $request): View
    {
        $employeeId = $request->input('employee_id');
        $month = (string) ($request->string('month')->toString() ?: now()->format('Y-m'));

        $start = Carbon::createFromFormat('Y-m', $month)->startOfMonth()->toDateString();
        $end = Carbon::createFromFormat('Y-m', $month)->endOfMonth()->toDateString();

        $leaves = Attendance::query()
            ->leaves()
            ->with(['employee:id,name,employee_code', 'recorder:id,name'])
            ->whereBetween('attendance_date', [$start, $end])
            ->when($employeeId, fn ($q) => $q->where('employee_id', $employeeId))
            ->latest('attendance_date')
            ->paginate(20)
            ->withQueryString();

        $employees = Employee::active()->orderBy('name')->get(['id', 'name', 'employee_code']);

        return view('leaves.index', compact('leaves', 'employees', 'employeeId', 'month'));
    }

    public function store(StoreLeaveRequest $request, AttendanceService $attendanceService): RedirectResponse
    {
        $data = $request->validated();
        $days = $attendanceService->markLeave(
            employeeId: (int) $data['employee_id'],
            startDate: $data['start_date'],
            endDate: $data['end_date'],
            status: AttendanceStatus::from($data['status']),
            remarks: $data['remarks'] ?? null,
        );

        return back()->with('success', "Recorded {$days} day(s) of ".AttendanceStatus::from($data['status'])->label().'.');
    }

    public function destroy(Attendance $attendance): RedirectResponse
    {
        if (! in_array($attendance->status, [AttendanceStatus::PaidLeave, AttendanceStatus::UnpaidLeave], true)) {
            return back()->with('error', 'Only leave entries can be deleted from this screen.');
        }

        $attendance->delete();

        return back()->with('success', 'Leave entry removed.');
    }
}
