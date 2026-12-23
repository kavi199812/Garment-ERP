<?php

namespace App\Services;

use App\Enums\AttendanceStatus;
use App\Enums\SalaryAdvanceStatus;
use App\Models\Attendance;
use App\Models\DailyProduction;
use App\Models\Employee;
use App\Models\Expense;
use App\Models\FinishedProduct;
use App\Models\MaterialUsage;
use App\Models\Payroll;
use App\Models\RawMaterial;
use App\Models\SalaryAdvance;
use App\Models\Sale;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportService
{
    /**
     * Profit & Loss statement (Admin only).
     */
    public function profitAndLoss(string $from, string $to): array
    {
        $salesTotal = round((float) Sale::whereBetween('sale_date', [$from, $to])->sum('total_amount'), 2);
        $salesPaid = round((float) Sale::whereBetween('sale_date', [$from, $to])->sum('paid_amount'), 2);
        $salesCount = Sale::whereBetween('sale_date', [$from, $to])->count();

        $expensesByCategory = Expense::query()
            ->join('expense_categories', 'expenses.expense_category_id', '=', 'expense_categories.id')
            ->whereBetween('expenses.expense_date', [$from, $to])
            ->whereNull('expenses.deleted_at')
            ->select(
                'expense_categories.name as category_name',
                'expense_categories.slug as category_slug',
                DB::raw('COUNT(expenses.id) as entries_count'),
                DB::raw('SUM(expenses.amount) as total_amount'),
            )
            ->groupBy('expense_categories.id', 'expense_categories.name', 'expense_categories.slug')
            ->orderByDesc('total_amount')
            ->get();

        $totalExpenses = round((float) $expensesByCategory->sum('total_amount'), 2);
        $netProfit = round($salesTotal - $totalExpenses, 2);

        return [
            'from' => $from,
            'to' => $to,
            'salesTotal' => $salesTotal,
            'salesPaid' => $salesPaid,
            'salesCount' => $salesCount,
            'expensesByCategory' => $expensesByCategory,
            'totalExpenses' => $totalExpenses,
            'netProfit' => $netProfit,
        ];
    }

    /**
     * Current stock & valuation for Raw Materials and Finished Products.
     */
    public function stockValuation(): array
    {
        $rawMaterials = RawMaterial::active()->orderBy('name')->get();
        $finishedProducts = FinishedProduct::active()->orderBy('name')->get();

        $rawValue = round((float) $rawMaterials->sum(fn (RawMaterial $m) => $m->stockValue()), 2);
        $finishedCostValue = round((float) $finishedProducts->sum(fn (FinishedProduct $p) => (float) $p->current_stock * (float) $p->cost_price), 2);
        $finishedRetailValue = round((float) $finishedProducts->sum(fn (FinishedProduct $p) => (float) $p->current_stock * (float) $p->selling_price), 2);

        return [
            'rawMaterials' => $rawMaterials,
            'finishedProducts' => $finishedProducts,
            'rawTotalValue' => $rawValue,
            'rawLowStockCount' => $rawMaterials->filter->isLowStock()->count(),
            'finishedCostValue' => $finishedCostValue,
            'finishedRetailValue' => $finishedRetailValue,
            'finishedLowStockCount' => $finishedProducts->filter->isLowStock()->count(),
        ];
    }

    /**
     * Sales & Customer Dues report.
     */
    public function salesAndCustomerDues(string $from, string $to, ?int $customerId = null): array
    {
        $sales = Sale::query()
            ->with('customer:id,name,phone')
            ->whereBetween('sale_date', [$from, $to])
            ->when($customerId, fn ($q) => $q->where('customer_id', $customerId))
            ->latest('sale_date')
            ->latest('id')
            ->get();

        $totalSales = round((float) $sales->sum('total_amount'), 2);
        $totalPaid = round((float) $sales->sum('paid_amount'), 2);
        $totalDue = round(max(0, $totalSales - $totalPaid), 2);

        $customerDues = $sales
            ->filter(fn (Sale $s) => $s->due_amount > 0)
            ->groupBy(fn (Sale $s) => $s->customer_id ?? 0)
            ->map(function ($rows) {
                $first = $rows->first();

                return (object) [
                    'customer_id' => $first->customer_id,
                    'customer_name' => $first->customer->name,
                    'phone' => $first->customer->phone ?? '—',
                    'unpaid_invoices' => $rows->count(),
                    'total_billed' => round((float) $rows->sum('total_amount'), 2),
                    'total_paid' => round((float) $rows->sum('paid_amount'), 2),
                    'total_due' => round((float) $rows->sum(fn (Sale $s) => $s->due_amount), 2),
                ];
            })
            ->sortByDesc('total_due')
            ->values();

        return [
            'from' => $from,
            'to' => $to,
            'sales' => $sales,
            'customerDues' => $customerDues,
            'summary' => [
                'invoiceCount' => $sales->count(),
                'totalSales' => $totalSales,
                'totalPaid' => $totalPaid,
                'totalDue' => $totalDue,
            ],
        ];
    }

    /**
     * Attendance & Payroll Summary for a selected YYYY-MM month (Admin only).
     */
    public function attendanceAndPayroll(string $monthYear): array
    {
        $start = Carbon::createFromFormat('Y-m', $monthYear)->startOfMonth()->toDateString();
        $end = Carbon::createFromFormat('Y-m', $monthYear)->endOfMonth()->toDateString();

        $employees = Employee::active()->with('role:id,name')->orderBy('name')->get();

        $attendanceGrouped = Attendance::query()
            ->whereBetween('attendance_date', [$start, $end])
            ->select('employee_id', 'status', DB::raw('COUNT(*) as total'))
            ->groupBy('employee_id', 'status')
            ->get()
            ->groupBy('employee_id');

        $advancesByEmp = SalaryAdvance::query()
            ->whereBetween('advance_date', [$start, $end])
            ->where('status', '!=', SalaryAdvanceStatus::Rejected)
            ->select('employee_id', DB::raw('SUM(amount) as total'))
            ->groupBy('employee_id')
            ->pluck('total', 'employee_id');

        $payrollsByEmp = Payroll::query()
            ->whereDate('period_start', $start)
            ->whereDate('period_end', $end)
            ->get()
            ->keyBy('employee_id');

        $rows = $employees->map(function (Employee $emp) use ($attendanceGrouped, $advancesByEmp, $payrollsByEmp) {
            $counts = ($attendanceGrouped->get($emp->id) ?? collect())->pluck('total', 'status');
            $payroll = $payrollsByEmp->get($emp->id);

            return (object) [
                'employee' => $emp,
                'present' => (int) ($counts[AttendanceStatus::Present->value] ?? 0),
                'half_day' => (int) ($counts[AttendanceStatus::HalfDay->value] ?? 0),
                'absent' => (int) ($counts[AttendanceStatus::Absent->value] ?? 0),
                'paid_leave' => (int) ($counts[AttendanceStatus::PaidLeave->value] ?? 0),
                'unpaid_leave' => (int) ($counts[AttendanceStatus::UnpaidLeave->value] ?? 0),
                'advances' => round((float) ($advancesByEmp[$emp->id] ?? 0), 2),
                'gross_salary' => $payroll ? (float) $payroll->gross_salary : 0.0,
                'net_salary' => $payroll ? (float) $payroll->net_salary : 0.0,
                'paid_amount' => $payroll ? (float) $payroll->paid_amount : 0.0,
                'payroll_status' => $payroll?->status?->label() ?? 'Not Generated',
            ];
        });

        return [
            'month' => $monthYear,
            'rows' => $rows,
            'totals' => [
                'employees' => $rows->count(),
                'advances' => round((float) $rows->sum('advances'), 2),
                'gross' => round((float) $rows->sum('gross_salary'), 2),
                'net' => round((float) $rows->sum('net_salary'), 2),
                'paid' => round((float) $rows->sum('paid_amount'), 2),
            ],
        ];
    }

    /**
     * Stream a UTF-8 CSV download (Excel-compatible).
     *
     * @param  array<int, string>  $headers
     * @param  iterable<int, array<int, scalar|null>>  $rows
     */
    public function streamCsv(string $filename, array $headers, iterable $rows): StreamedResponse
    {
        return response()->streamDownload(function () use ($headers, $rows) {
            $out = fopen('php://output', 'w');
            // UTF-8 BOM for clean Excel opening
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, $headers);
            foreach ($rows as $row) {
                fputcsv($out, $row);
            }
            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
