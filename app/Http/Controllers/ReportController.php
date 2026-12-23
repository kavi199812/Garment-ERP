<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Services\ReportService;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function __construct(
        private readonly ReportService $reportService,
    ) {}

    public function index(): View
    {
        return view('reports.index');
    }

    public function profitAndLoss(Request $request): View|StreamedResponse
    {
        $from = (string) ($request->string('from')->toString() ?: today()->startOfMonth()->toDateString());
        $to = (string) ($request->string('to')->toString() ?: today()->toDateString());

        $data = $this->reportService->profitAndLoss($from, $to);

        if ($request->string('export')->toString() === 'csv') {
            $rows = collect([
                ['Revenue', 'Total Sales Revenue', $data['salesCount'], $data['salesTotal']],
            ])->merge(
                $data['expensesByCategory']->map(fn ($c) => ['Expense', $c->category_name, $c->entries_count, -$c->total_amount])
            )->push(['Summary', 'Total Expenses', '', -$data['totalExpenses']])
                ->push(['Summary', 'Net Profit / Loss', '', $data['netProfit']]);

            return $this->reportService->streamCsv("profit-loss-{$from}-to-{$to}.csv", ['Section', 'Category', 'Entries', 'Amount'], $rows);
        }

        return view('reports.profit-loss', $data);
    }

    public function stockValuation(Request $request): View|StreamedResponse
    {
        $data = $this->reportService->stockValuation();

        if ($request->string('export')->toString() === 'csv') {
            $type = $request->string('type')->toString() === 'finished' ? 'finished' : 'raw';
            if ($type === 'finished') {
                $rows = $data['finishedProducts']->map(fn ($p) => [
                    $p->sku, $p->name, $p->size, $p->color, $p->unit->value,
                    (float) $p->current_stock, (float) $p->reorder_level, (float) $p->selling_price,
                    round((float) $p->current_stock * (float) $p->selling_price, 2),
                ]);

                return $this->reportService->streamCsv('finished-goods-stock.csv', ['SKU', 'Name', 'Size', 'Color', 'Unit', 'Stock', 'Reorder', 'Selling Price', 'Retail Value'], $rows);
            }

            $rows = $data['rawMaterials']->map(fn ($m) => [
                $m->sku, $m->name, $m->category, $m->unit->value,
                (float) $m->current_stock, (float) $m->reorder_level, (float) $m->average_cost, $m->stockValue(),
            ]);

            return $this->reportService->streamCsv('raw-materials-stock.csv', ['SKU', 'Name', 'Category', 'Unit', 'Stock', 'Reorder', 'Avg Cost', 'Stock Value'], $rows);
        }

        return view('reports.stock-valuation', $data);
    }

    public function salesAndCustomerDues(Request $request): View|StreamedResponse
    {
        $from = (string) ($request->string('from')->toString() ?: today()->startOfMonth()->toDateString());
        $to = (string) ($request->string('to')->toString() ?: today()->toDateString());
        $customerId = $request->integer('customer_id') ?: null;

        $data = $this->reportService->salesAndCustomerDues($from, $to, $customerId);

        if ($request->string('export')->toString() === 'csv') {
            $rows = $data['sales']->map(fn ($s) => [
                $s->invoice_no, $s->sale_date->toDateString(), $s->customer->name,
                (float) $s->total_amount, (float) $s->paid_amount, $s->due_amount, $s->payment_status->label(),
            ]);

            return $this->reportService->streamCsv("sales-report-{$from}-to-{$to}.csv", ['Invoice', 'Date', 'Customer', 'Total', 'Paid', 'Due', 'Status'], $rows);
        }

        $customers = Customer::orderBy('name')->get(['id', 'name']);

        return view('reports.sales-customer-dues', $data + compact('customers', 'customerId'));
    }

    public function attendanceAndPayroll(Request $request): View|StreamedResponse
    {
        $month = (string) ($request->string('month')->toString() ?: now()->format('Y-m'));
        $data = $this->reportService->attendanceAndPayroll($month);

        if ($request->string('export')->toString() === 'csv') {
            $rows = $data['rows']->map(fn ($r) => [
                $r->employee->employee_code, $r->employee->name, $r->employee->role->name,
                $r->present, $r->half_day, $r->absent, $r->paid_leave, $r->unpaid_leave,
                $r->advances, $r->gross_salary, $r->net_salary, $r->payroll_status,
            ]);

            return $this->reportService->streamCsv("attendance-payroll-{$month}.csv", [
                'Code', 'Employee', 'Role', 'Present', 'Half Day', 'Absent', 'Paid Leave', 'Unpaid Leave', 'Advances', 'Gross', 'Net', 'Status',
            ], $rows);
        }

        return view('reports.attendance-payroll', $data);
    }
}
