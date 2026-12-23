<?php

namespace App\Http\Controllers;

use App\Enums\AttendanceStatus;
use App\Enums\EmployeeStatus;
use App\Enums\SalaryType;
use App\Http\Requests\StoreEmployeeRequest;
use App\Http\Requests\UpdateEmployeeRequest;
use App\Models\Employee;
use App\Models\EmployeeRole;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class EmployeeController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->string('search'));
        $roleId = $request->input('employee_role_id');
        $status = $request->input('status');

        $employees = Employee::query()
            ->with('role:id,name')
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                        ->orWhere('employee_code', 'like', "%{$search}%")
                        ->orWhere('biometric_id', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%")
                        ->orWhere('national_id', 'like', "%{$search}%");
                });
            })
            ->when($roleId, fn ($q) => $q->where('employee_role_id', $roleId))
            ->when($status, fn ($q) => $q->where('status', $status))
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        $roles = EmployeeRole::orderBy('name')->get(['id', 'name']);
        $statuses = EmployeeStatus::options();

        return view('employees.index', compact('employees', 'roles', 'statuses', 'search', 'roleId', 'status'));
    }

    public function create(): View
    {
        $roles = EmployeeRole::active()->orderBy('name')->get(['id', 'name', 'default_salary']);
        $statuses = EmployeeStatus::options();
        $nextCode = $this->generateEmployeeCode();

        return view('employees.create', compact('roles', 'statuses', 'nextCode'));
    }

    public function store(StoreEmployeeRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['employee_code'] = $data['employee_code'] ?: $this->generateEmployeeCode();
        $data['salary_type'] = SalaryType::Daily->value;

        $employee = Employee::create($data);

        return redirect()
            ->route('employees.show', $employee)
            ->with('success', "Employee \"{$employee->name}\" added successfully.");
    }

    public function show(Request $request, Employee $employee): View
    {
        $employee->load('role');

        $monthStart = today()->startOfMonth()->toDateString();
        $monthEnd = today()->endOfMonth()->toDateString();

        $monthCounts = $employee->attendances()
            ->whereBetween('attendance_date', [$monthStart, $monthEnd])
            ->select('status', DB::raw('COUNT(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status');

        $attendanceSummary = [
            'present' => (int) ($monthCounts[AttendanceStatus::Present->value] ?? 0),
            'half_day' => (int) ($monthCounts[AttendanceStatus::HalfDay->value] ?? 0),
            'absent' => (int) ($monthCounts[AttendanceStatus::Absent->value] ?? 0),
            'paid_leave' => (int) ($monthCounts[AttendanceStatus::PaidLeave->value] ?? 0),
            'unpaid_leave' => (int) ($monthCounts[AttendanceStatus::UnpaidLeave->value] ?? 0),
        ];

        $leaves = $employee->attendances()
            ->leaves()
            ->latest('attendance_date')
            ->limit(15)
            ->get();

        $canViewFinancials = $request->user()?->can('payroll.view') ?? false;

        $advances = $canViewFinancials
            ? $employee->salaryAdvances()->latest('advance_date')->limit(15)->get()
            : collect();

        $payrolls = $canViewFinancials
            ? $employee->payrolls()->latest('period_start')->limit(12)->get()
            : collect();

        return view('employees.show', compact(
            'employee',
            'attendanceSummary',
            'leaves',
            'advances',
            'payrolls',
            'canViewFinancials',
        ));
    }

    public function edit(Employee $employee): View
    {
        $roles = EmployeeRole::orderBy('name')->get(['id', 'name', 'default_salary']);
        $statuses = EmployeeStatus::options();

        return view('employees.edit', compact('employee', 'roles', 'statuses'));
    }

    public function update(UpdateEmployeeRequest $request, Employee $employee): RedirectResponse
    {
        $data = $request->validated();
        $mode = $data['rate_apply_mode'] ?? 'next_month';
        unset($data['rate_apply_mode']);

        $oldRate = round((float) $employee->basic_salary, 2);
        $newRate = round((float) $data['basic_salary'], 2);
        $message = "Employee \"{$data['name']}\" updated.";

        if ($newRate !== $oldRate) {
            if ($mode === 'next_month') {
                $effectiveDate = today()->addMonthNoOverflow()->startOfMonth();
                $data['basic_salary'] = $oldRate;
                $data['next_basic_salary'] = $newRate;
                $data['next_salary_effective_from'] = $effectiveDate->toDateString();
                $message = "Employee \"{$data['name']}\" updated. New daily rate ".number_format($newRate, 2)." will apply from {$effectiveDate->format('d M Y')} (current month remains ".number_format($oldRate, 2).').';
            } else {
                $data['next_basic_salary'] = null;
                $data['next_salary_effective_from'] = null;
            }
        }

        $employee->update($data);

        return redirect()
            ->route('employees.show', $employee)
            ->with('success', $message);
    }

    public function destroy(Employee $employee): RedirectResponse
    {
        $name = $employee->name;
        $employee->delete();

        return redirect()
            ->route('employees.index')
            ->with('success', "Employee \"{$name}\" archived.");
    }

    private function generateEmployeeCode(): string
    {
        $prefix = 'EMP-';
        $last = Employee::withTrashed()
            ->where('employee_code', 'like', $prefix.'%')
            ->orderByDesc('id')
            ->value('employee_code');

        $next = $last ? ((int) str_replace($prefix, '', $last)) + 1 : 1;

        return $prefix.str_pad((string) $next, 4, '0', STR_PAD_LEFT);
    }
}
