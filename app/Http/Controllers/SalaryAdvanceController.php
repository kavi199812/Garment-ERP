<?php

namespace App\Http\Controllers;

use App\Enums\PaymentMethod;
use App\Enums\SalaryAdvanceStatus;
use App\Http\Requests\StoreSalaryAdvanceRequest;
use App\Models\Employee;
use App\Models\SalaryAdvance;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SalaryAdvanceController extends Controller
{
    public function index(Request $request): View
    {
        $employeeId = $request->input('employee_id');
        $month = (string) ($request->string('month')->toString() ?: now()->format('Y-m'));

        $start = Carbon::createFromFormat('Y-m', $month)->startOfMonth()->toDateString();
        $end = Carbon::createFromFormat('Y-m', $month)->endOfMonth()->toDateString();

        $query = SalaryAdvance::query()
            ->with(['employee:id,name,employee_code', 'creator:id,name'])
            ->whereBetween('advance_date', [$start, $end])
            ->when($employeeId, fn ($q) => $q->where('employee_id', $employeeId));

        $totalIssued = round((float) (clone $query)->sum('amount'), 2);
        $advances = $query->latest('advance_date')->latest('id')->paginate(20)->withQueryString();

        $employees = Employee::active()->orderBy('name')->get(['id', 'name', 'employee_code']);
        $paymentMethods = PaymentMethod::options();

        return view('advances.index', compact('advances', 'employees', 'paymentMethods', 'employeeId', 'month', 'totalIssued'));
    }

    public function store(StoreSalaryAdvanceRequest $request): RedirectResponse
    {
        $data = $request->validated();

        SalaryAdvance::create([
            'employee_id' => (int) $data['employee_id'],
            'advance_date' => $data['advance_date'],
            'amount' => $data['amount'],
            'payment_method' => $data['payment_method'],
            'status' => SalaryAdvanceStatus::Approved,
            'reason' => $data['reason'] ?? null,
            'approved_by' => $request->user()->id,
            'approved_at' => now(),
        ]);

        return back()->with('success', 'Salary advance recorded.');
    }

    public function destroy(SalaryAdvance $advance): RedirectResponse
    {
        if ($advance->status === SalaryAdvanceStatus::Recovered) {
            return back()->with('error', 'Cannot delete an advance that has already been recovered in a paid payroll.');
        }

        $advance->delete();

        return back()->with('success', 'Salary advance deleted.');
    }
}
