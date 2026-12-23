<?php

namespace App\Http\Controllers;

use App\Models\Purchase;
use App\Models\Supplier;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SupplierDueReportController extends Controller
{
    public function __invoke(Request $request): View
    {
        $filters = $request->only(['supplier_id', 'from', 'to']);

        $unpaidPurchases = Purchase::query()
            ->withDues()
            ->with('supplier:id,name,company_name,phone')
            ->when(! empty($filters['supplier_id']), fn ($q) => $q->where('supplier_id', $filters['supplier_id']))
            ->when(! empty($filters['from']), fn ($q) => $q->whereDate('purchase_date', '>=', $filters['from']))
            ->when(! empty($filters['to']), fn ($q) => $q->whereDate('purchase_date', '<=', $filters['to']))
            ->orderBy('purchase_date')
            ->orderBy('id')
            ->get();

        $supplierGroups = $unpaidPurchases
            ->groupBy('supplier_id')
            ->map(function ($invoices) {
                $supplier = $invoices->first()->supplier;
                $totalAmount = round((float) $invoices->sum('total_amount'), 2);
                $paidAmount = round((float) $invoices->sum('paid_amount'), 2);
                $dueAmount = round($totalAmount - $paidAmount, 2);
                $oldestDate = $invoices->min('purchase_date');
                $overdueCount = $invoices->filter(
                    fn (Purchase $p) => $p->due_date !== null && $p->due_date->isPast()
                )->count();

                return (object) [
                    'supplier' => $supplier,
                    'invoice_count' => $invoices->count(),
                    'total_amount' => $totalAmount,
                    'paid_amount' => $paidAmount,
                    'due_amount' => $dueAmount,
                    'oldest_date' => $oldestDate,
                    'overdue_count' => $overdueCount,
                    'invoices' => $invoices,
                ];
            })
            ->sortByDesc('due_amount')
            ->values();

        $today = today();
        $overdueInvoices = $unpaidPurchases->filter(
            fn (Purchase $p) => $p->due_date !== null && $p->due_date->lt($today)
        );

        $summary = [
            'totalPayable' => round((float) $unpaidPurchases->sum(fn (Purchase $p) => $p->due_amount), 2),
            'totalUnpaidInvoices' => $unpaidPurchases->count(),
            'suppliersWithDues' => $supplierGroups->count(),
            'overdueCount' => $overdueInvoices->count(),
            'oldestDueDate' => $unpaidPurchases->min('purchase_date'),
        ];

        $suppliers = Supplier::orderBy('name')->get(['id', 'name']);

        return view('reports.supplier-dues', compact('supplierGroups', 'summary', 'suppliers', 'filters'));
    }
}
