<?php

namespace App\Http\Controllers;

use App\Enums\PaymentMethod;
use App\Enums\PayrollStatus;
use App\Http\Requests\GeneratePayrollRequest;
use App\Models\Payroll;
use App\Services\PayrollService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PayrollController extends Controller
{
    public function index(Request $request): View
    {
        $month = (string) ($request->string('month')->toString() ?: now()->format('Y-m'));
        $start = Carbon::createFromFormat('Y-m', $month)->startOfMonth()->toDateString();
        $end = Carbon::createFromFormat('Y-m', $month)->endOfMonth()->toDateString();

        $payrolls = Payroll::query()
            ->with(['employee.role', 'payer:id,name'])
            ->whereDate('period_start', $start)
            ->whereDate('period_end', $end)
            ->orderBy('id')
            ->get();

        $summary = [
            'employees' => $payrolls->count(),
            'totalGross' => round((float) $payrolls->sum('gross_salary'), 2),
            'totalAdvances' => round((float) $payrolls->sum('advance_deduction'), 2),
            'totalNet' => round((float) $payrolls->sum('net_salary'), 2),
            'draftCount' => $payrolls->where('status', PayrollStatus::Draft)->count(),
            'paidCount' => $payrolls->where('status', PayrollStatus::Paid)->count(),
        ];

        $paymentMethods = PaymentMethod::options();

        return view('payrolls.index', compact('month', 'payrolls', 'summary', 'paymentMethods'));
    }

    public function generate(GeneratePayrollRequest $request, PayrollService $payrollService): RedirectResponse
    {
        $month = $request->validated('month_year');
        $generated = $payrollService->generateMonthlyPayroll($month);

        return redirect()
            ->route('payrolls.index', ['month' => $month])
            ->with('success', "Calculated daily-wage payroll for {$generated->count()} active employee(s) ({$month}). Review before marking as paid.");
    }

    public function pay(Request $request, Payroll $payroll, PayrollService $payrollService): RedirectResponse
    {
        $validated = $request->validate([
            'payment_date' => ['nullable', 'date'],
            'payment_method' => ['nullable', 'string'],
        ]);

        $payrollService->markAsPaid(
            payroll: $payroll,
            paymentDate: $validated['payment_date'] ?? today()->toDateString(),
            paymentMethod: $validated['payment_method'] ?? PaymentMethod::Cash->value,
        );

        return back()->with('success', "Marked {$payroll->employee->name}'s payroll as Paid and synced to Salaries expenses.");
    }

    public function bulkPay(Request $request, PayrollService $payrollService): RedirectResponse
    {
        $validated = $request->validate([
            'month_year' => ['required', 'date_format:Y-m'],
            'payment_date' => ['nullable', 'date'],
            'payment_method' => ['nullable', 'string'],
        ]);

        $count = $payrollService->markMonthAsPaid(
            monthYear: $validated['month_year'],
            paymentDate: $validated['payment_date'] ?? today()->toDateString(),
            paymentMethod: $validated['payment_method'] ?? PaymentMethod::Cash->value,
        );

        return redirect()
            ->route('payrolls.index', ['month' => $validated['month_year']])
            ->with('success', "Marked {$count} draft payroll(s) as Paid and synced to Salaries expenses.");
    }

    public function print(Payroll $payroll): View
    {
        $payroll->load(['employee.role', 'payer:id,name']);

        return view('payrolls.print', compact('payroll'));
    }
}
