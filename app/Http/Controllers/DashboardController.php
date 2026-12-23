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
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Real-time ERP Dashboard overview.
 */
class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $today = today();
        $monthStart = $today->copy()->startOfMonth();
        $canViewFinancials = $request->user()?->canAny(['dashboard.view_financials', 'reports.profit_loss']) ?? false;

        $attendanceToday = Attendance::whereDate('attendance_date', $today)
            ->select('status', DB::raw('COUNT(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status');

        $salesMonth = (float) Sale::whereBetween('sale_date', [$monthStart, $today])->sum('total_amount');
        $expensesMonth = $canViewFinancials
            ? (float) Expense::whereBetween('expense_date', [$monthStart, $today])->sum('amount')
            : 0.0;

        $stats = [
            'salesToday' => (float) Sale::whereDate('sale_date', $today)->sum('total_amount'),
            'salesMonth' => $salesMonth,
            'producedToday' => (float) DailyProduction::whereDate('production_date', $today)->sum('quantity'),
            'activeEmployees' => Employee::active()->count(),
            'presentToday' => (int) ($attendanceToday[AttendanceStatus::Present->value] ?? 0)
                + (int) ($attendanceToday[AttendanceStatus::HalfDay->value] ?? 0),
            'absentToday' => (int) ($attendanceToday[AttendanceStatus::Absent->value] ?? 0),
            'onLeaveToday' => (int) ($attendanceToday[AttendanceStatus::PaidLeave->value] ?? 0)
                + (int) ($attendanceToday[AttendanceStatus::UnpaidLeave->value] ?? 0),
            'expensesMonth' => $expensesMonth,
            'estNetProfit' => round($salesMonth - $expensesMonth, 2),
            'lowStockCount' => RawMaterial::active()->lowStock()->count(),
            'supplierDues' => (float) Purchase::withDues()->sum(DB::raw('total_amount - paid_amount')),
            'customerDues' => (float) Sale::where('payment_status', '!=', PaymentStatus::Paid)->sum(DB::raw('total_amount - paid_amount')),
        ];

        $lowStock = RawMaterial::active()->lowStock()
            ->orderByRaw('current_stock - reorder_level')
            ->limit(5)
            ->get(['id', 'name', 'sku', 'unit', 'current_stock', 'reorder_level']);

        $recentSales = Sale::with('customer:id,name')
            ->latest('sale_date')->latest('id')
            ->limit(5)
            ->get(['id', 'invoice_no', 'customer_id', 'sale_date', 'total_amount', 'payment_status']);

        $recentProductions = DailyProduction::with('finishedProduct:id,name,sku,size,unit')
            ->latest('production_date')->latest('id')
            ->limit(5)
            ->get(['id', 'batch_no', 'production_date', 'finished_product_id', 'quantity']);

        return view('dashboard', compact('stats', 'lowStock', 'recentSales', 'recentProductions', 'canViewFinancials'));
    }
}
