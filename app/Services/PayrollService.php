<?php

namespace App\Services;

use App\Enums\AttendanceStatus;
use App\Enums\PaymentMethod;
use App\Enums\PayrollStatus;
use App\Enums\SalaryAdvanceStatus;
use App\Models\Attendance;
use App\Models\Employee;
use App\Models\Payroll;
use App\Models\SalaryAdvance;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PayrollService
{
    public function __construct(
        private readonly ExpenseSyncService $expenseSyncService,
    ) {}

    /**
     * Generate (or refresh draft) daily-wage payrolls for all active employees for a given YYYY-MM month.
     * Already-paid payrolls are locked and untouched.
     *
     * @return Collection<int, Payroll>
     */
    public function generateMonthlyPayroll(string $monthYear): Collection
    {
        $start = Carbon::createFromFormat('Y-m', $monthYear)->startOfMonth();
        $end = $start->copy()->endOfMonth();
        $startStr = $start->toDateString();
        $endStr = $end->toDateString();
        $generatorId = Auth::id();

        return DB::transaction(function () use ($startStr, $endStr, $start, $generatorId) {
            $employees = Employee::active()->with('role')->orderBy('name')->get();
            $results = collect();

            foreach ($employees as $employee) {
                $existing = Payroll::query()
                    ->where('employee_id', $employee->id)
                    ->whereDate('period_start', $startStr)
                    ->whereDate('period_end', $endStr)
                    ->lockForUpdate()
                    ->first();

                if ($existing && $existing->isLocked()) {
                    $results->push($existing);

                    continue;
                }

                $attendanceCounts = Attendance::query()
                    ->where('employee_id', $employee->id)
                    ->whereBetween('attendance_date', [$startStr, $endStr])
                    ->select('status', DB::raw('COUNT(*) as total'))
                    ->groupBy('status')
                    ->pluck('total', 'status');

                $presentDays = (float) ($attendanceCounts[AttendanceStatus::Present->value] ?? 0);
                $halfDays = (float) ($attendanceCounts[AttendanceStatus::HalfDay->value] ?? 0);
                $absentDays = (float) ($attendanceCounts[AttendanceStatus::Absent->value] ?? 0);
                $paidLeaves = (float) ($attendanceCounts[AttendanceStatus::PaidLeave->value] ?? 0);
                $unpaidLeaves = (float) ($attendanceCounts[AttendanceStatus::UnpaidLeave->value] ?? 0);

                $totalDaysWorked = round($presentDays + ($halfDays * 0.5), 2);
                $dailyRateSnapshot = $employee->effectiveDailyRateForMonth($start);
                $grossSalary = round(($totalDaysWorked + $paidLeaves) * $dailyRateSnapshot, 2);

                $totalAdvances = round((float) SalaryAdvance::query()
                    ->where('employee_id', $employee->id)
                    ->whereBetween('advance_date', [$startStr, $endStr])
                    ->where('status', '!=', SalaryAdvanceStatus::Rejected)
                    ->sum('amount'), 2);

                $netSalary = round($grossSalary - $totalAdvances, 2);

                $attributes = [
                    'working_days' => $start->daysInMonth,
                    'present_days' => $presentDays,
                    'absent_days' => $absentDays,
                    'half_days' => $halfDays,
                    'paid_leave_days' => $paidLeaves,
                    'unpaid_leave_days' => $unpaidLeaves,
                    'basic_salary' => $dailyRateSnapshot,
                    'earned_salary' => $grossSalary,
                    'gross_salary' => $grossSalary,
                    'advance_deduction' => $totalAdvances,
                    'net_salary' => $netSalary,
                    'status' => PayrollStatus::Draft,
                    'generated_by' => $generatorId,
                ];

                if ($existing) {
                    $existing->update($attributes);
                    $results->push($existing->fresh());
                } else {
                    $results->push(Payroll::create($attributes + [
                        'employee_id' => $employee->id,
                        'period_start' => $startStr,
                        'period_end' => $endStr,
                    ]));
                }
            }

            activity('payroll')
                ->event('generated')
                ->withProperties([
                    'month_year' => $start->format('Y-m'),
                    'employees_count' => $results->count(),
                    'ip_address' => request()?->ip(),
                ])
                ->log("Generated monthly payroll for {$start->format('Y-m')} ({$results->count()} employees)");

            return $results;
        });
    }

    /**
     * Mark a single payroll as Paid, recover its month's advances, and auto-sync an Expense under "Salaries".
     */
    public function markAsPaid(Payroll $payroll, ?string $paymentDate = null, string $paymentMethod = 'cash'): Payroll
    {
        return DB::transaction(function () use ($payroll, $paymentDate, $paymentMethod) {
            /** @var Payroll $locked */
            $locked = Payroll::lockForUpdate()->with('employee')->findOrFail($payroll->id);

            if ($locked->status === PayrollStatus::Paid) {
                throw ValidationException::withMessages([
                    'payroll' => 'This payroll has already been marked as paid.',
                ]);
            }

            $paidDate = $paymentDate ?: today()->toDateString();
            $payableAmount = max(0, round((float) $locked->net_salary, 2));

            $locked->update([
                'status' => PayrollStatus::Paid,
                'paid_amount' => $payableAmount,
                'payment_date' => $paidDate,
                'payment_method' => PaymentMethod::tryFrom($paymentMethod) ?? PaymentMethod::Cash,
                'paid_by' => Auth::id(),
            ]);

            // Mark the employee's advances for this payroll period as recovered and record pivot links.
            $advances = SalaryAdvance::query()
                ->where('employee_id', $locked->employee_id)
                ->whereBetween('advance_date', [$locked->period_start->toDateString(), $locked->period_end->toDateString()])
                ->where('status', '!=', SalaryAdvanceStatus::Rejected)
                ->lockForUpdate()
                ->get();

            foreach ($advances as $advance) {
                $advance->update([
                    'recovered_amount' => $advance->amount,
                    'status' => SalaryAdvanceStatus::Recovered,
                ]);
                $locked->advanceDeductions()->syncWithoutDetaching([
                    $advance->id => ['amount' => $advance->amount],
                ]);
            }

            if ($payableAmount > 0) {
                $this->expenseSyncService->syncPayroll($locked);
            }

            // If this paid month reached a scheduled rate change, promote next_basic_salary to active basic_salary.
            if ($locked->employee
                && $locked->employee->hasScheduledRateChange()
                && $locked->period_start->gte($locked->employee->next_salary_effective_from)) {
                $locked->employee->update([
                    'basic_salary' => $locked->employee->next_basic_salary,
                    'next_basic_salary' => null,
                    'next_salary_effective_from' => null,
                ]);
            }

            $empName = $locked->employee?->name ?? 'Employee';
            $monthYear = $locked->period_start->format('Y-m');
            activity('payroll')
                ->performedOn($locked)
                ->event('paid')
                ->withProperties([
                    'employee_id' => $locked->employee_id,
                    'month_year' => $monthYear,
                    'amount' => $payableAmount,
                    'ip_address' => request()?->ip(),
                ])
                ->log("Paid salary of ".number_format($payableAmount, 2)." to {$empName} for {$monthYear}");

            return $locked->fresh(['employee.role', 'payer']);
        });
    }

    /**
     * Bulk mark all draft payrolls in a given YYYY-MM month as Paid.
     */
    public function markMonthAsPaid(string $monthYear, ?string $paymentDate = null, string $paymentMethod = 'cash'): int
    {
        $start = Carbon::createFromFormat('Y-m', $monthYear)->startOfMonth()->toDateString();
        $end = Carbon::createFromFormat('Y-m', $monthYear)->endOfMonth()->toDateString();

        return DB::transaction(function () use ($start, $end, $paymentDate, $paymentMethod) {
            $drafts = Payroll::query()
                ->whereDate('period_start', $start)
                ->whereDate('period_end', $end)
                ->where('status', PayrollStatus::Draft)
                ->get();

            $count = 0;
            foreach ($drafts as $payroll) {
                $this->markAsPaid($payroll, $paymentDate, $paymentMethod);
                $count++;
            }

            return $count;
        });
    }
}
