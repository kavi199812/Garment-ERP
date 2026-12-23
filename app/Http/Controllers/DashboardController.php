<?php

namespace App\Http\Controllers;

use App\Enums\AttendanceStatus;
use App\Enums\PaymentStatus;
use App\Models\Attendance;
use App\Models\DailyProduction;
use App\Models\Employee;
use App\Models\Expense;
use App\Models\Purchase;
use App\Models\RawMaterial;
use App\Models\Sale;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Real-time & period-filterable ERP Dashboard overview.
 */
class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $today = today();
        $range = (string) ($request->string('range')->toString() ?: 'today');
        $canViewFinancials = $request->user()?->canAny(['dashboard.view_financials', 'reports.profit_loss']) ?? false;

        [$from, $to, $periodLabel] = match ($range) {
            'yesterday' => [$today->copy()->subDay(), $today->copy()->subDay(), 'Yesterday'],
            'this_week' => [$today->copy()->startOfWeek(), $today->copy()->endOfWeek(), 'This Week'],
            'this_month' => [$today->copy()->startOfMonth(), $today->copy()->endOfMonth(), 'This Month'],
            'last_month' => [$today->copy()->subMonthNoOverflow()->startOfMonth(), $today->copy()->subMonthNoOverflow()->endOfMonth(), 'Last Month'],
            'custom' => $this->resolveCustomRange($request, $today),
            default => [$today->copy(), $today->copy(), 'Today'],
        };

        if (! in_array($range, ['today', 'yesterday', 'this_week', 'this_month', 'last_month', 'custom'], true)) {
            $range = 'today';
        }

        $fromStr = $from->toDateString();
        $toStr = $to->toDateString();
        $isSingleDay = $fromStr === $toStr;

        $attendanceCounts = Attendance::whereBetween('attendance_date', [$fromStr, $toStr])
            ->select('status', DB::raw('COUNT(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status');

        $salesPeriod = (float) Sale::whereBetween('sale_date', [$fromStr, $toStr])->sum('total_amount');
        $salesCollected = (float) Sale::whereBetween('sale_date', [$fromStr, $toStr])->sum('paid_amount');
        $salesCount = Sale::whereBetween('sale_date', [$fromStr, $toStr])->count();

        $expensesPeriod = $canViewFinancials
            ? (float) Expense::whereBetween('expense_date', [$fromStr, $toStr])->sum('amount')
            : 0.0;

        $stats = [
            'salesPeriod' => $salesPeriod,
            'salesCollected' => $salesCollected,
            'salesCount' => $salesCount,
            'producedPeriod' => (float) DailyProduction::whereBetween('production_date', [$fromStr, $toStr])->sum('quantity'),
            'activeEmployees' => Employee::active()->count(),
            'presentCount' => (int) ($attendanceCounts[AttendanceStatus::Present->value] ?? 0)
                + (int) ($attendanceCounts[AttendanceStatus::HalfDay->value] ?? 0),
            'absentCount' => (int) ($attendanceCounts[AttendanceStatus::Absent->value] ?? 0),
            'onLeaveCount' => (int) ($attendanceCounts[AttendanceStatus::PaidLeave->value] ?? 0)
                + (int) ($attendanceCounts[AttendanceStatus::UnpaidLeave->value] ?? 0),
            'expensesPeriod' => $expensesPeriod,
            'estNetProfit' => round($salesPeriod - $expensesPeriod, 2),
            // Real-time alerts (always current)
            'lowStockCount' => RawMaterial::active()->lowStock()->count(),
            'supplierDues' => (float) Purchase::withDues()->sum(DB::raw('total_amount - paid_amount')),
            'customerDues' => (float) Sale::where('payment_status', '!=', PaymentStatus::Paid)->sum(DB::raw('total_amount - paid_amount')),
        ];

        $lowStock = RawMaterial::active()->lowStock()
            ->orderByRaw('current_stock - reorder_level')
            ->limit(5)
            ->get(['id', 'name', 'sku', 'unit', 'current_stock', 'reorder_level']);

        $recentSales = Sale::with('customer:id,name')
            ->whereBetween('sale_date', [$fromStr, $toStr])
            ->latest('sale_date')->latest('id')
            ->limit(5)
            ->get(['id', 'invoice_no', 'customer_id', 'sale_date', 'total_amount', 'payment_status']);

        $recentProductions = DailyProduction::with('finishedProduct:id,name,sku,size,unit')
            ->whereBetween('production_date', [$fromStr, $toStr])
            ->latest('production_date')->latest('id')
            ->limit(5)
            ->get(['id', 'batch_no', 'production_date', 'finished_product_id', 'quantity']);

        $period = [
            'range' => $range,
            'from' => $fromStr,
            'to' => $toStr,
            'label' => $periodLabel,
            'isSingleDay' => $isSingleDay,
            'dateRangeText' => $isSingleDay
                ? $from->format('d M Y')
                : $from->format('d M Y').' – '.$to->format('d M Y'),
        ];

        return view('dashboard', compact('stats', 'lowStock', 'recentSales', 'recentProductions', 'canViewFinancials', 'period'));
    }

    /** @return array{0: Carbon, 1: Carbon, 2: string} */
    private function resolveCustomRange(Request $request, Carbon $today): array
    {
        try {
            $from = $request->filled('from') ? Carbon::parse((string) $request->input('from'))->startOfDay() : $today->copy()->startOfMonth();
            $to = $request->filled('to') ? Carbon::parse((string) $request->input('to'))->startOfDay() : $today->copy();
        } catch (\Throwable) {
            return [$today->copy(), $today->copy(), 'Today'];
        }

        if ($to->lt($from)) {
            [$from, $to] = [$to, $from];
        }

        return [$from, $to, 'Custom Range'];
    }
}
