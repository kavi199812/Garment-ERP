<?php

namespace App\Services;

use App\Enums\AttendanceStatus;
use App\Models\Attendance;
use App\Models\DailyProduction;
use App\Models\Employee;
use App\Models\FinishedProduct;
use App\Models\MaterialUsage;
use App\Models\Purchase;
use App\Models\RawMaterial;
use App\Models\Sale;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Strictly read-only ERP data tools for Claude Tool Calling.
 * Every tool enforces Spatie RBAC permissions for the authenticated user so sensitive data never leaks.
 */
class AiToolService
{
    public function __construct(
        private readonly ReportService $reportService,
    ) {}

    /**
     * Anthropic tool definitions schema.
     *
     * @return array<int, array<string, mixed>>
     */
    public function definitions(): array
    {
        return [
            [
                'name' => 'get_sales_summary',
                'description' => 'Get total sales revenue, invoice count, paid amount, and remaining due for a date range (YYYY-MM-DD).',
                'input_schema' => [
                    'type' => 'object',
                    'properties' => [
                        'start_date' => ['type' => 'string', 'description' => 'Start date in YYYY-MM-DD format'],
                        'end_date' => ['type' => 'string', 'description' => 'End date in YYYY-MM-DD format'],
                    ],
                    'required' => ['start_date', 'end_date'],
                ],
            ],
            [
                'name' => 'get_low_stock_materials',
                'description' => 'List active raw materials where current_stock is at or below reorder_level.',
                'input_schema' => [
                    'type' => 'object',
                    'properties' => (object) [],
                ],
            ],
            [
                'name' => 'get_finished_goods_stock',
                'description' => 'Get finished garment products stock levels, sizes, colors, and selling prices. Optional search term filters by name, SKU, size, or color.',
                'input_schema' => [
                    'type' => 'object',
                    'properties' => [
                        'search' => ['type' => 'string', 'description' => 'Optional search keyword for product name, SKU, size, or color'],
                    ],
                ],
            ],
            [
                'name' => 'get_production_summary',
                'description' => 'Get finished garments produced and raw materials consumed for a date range (YYYY-MM-DD).',
                'input_schema' => [
                    'type' => 'object',
                    'properties' => [
                        'start_date' => ['type' => 'string', 'description' => 'Start date in YYYY-MM-DD format'],
                        'end_date' => ['type' => 'string', 'description' => 'End date in YYYY-MM-DD format'],
                    ],
                    'required' => ['start_date', 'end_date'],
                ],
            ],
            [
                'name' => 'get_supplier_dues',
                'description' => 'Get total payable supplier dues, unpaid invoice counts, and top suppliers with outstanding balances.',
                'input_schema' => [
                    'type' => 'object',
                    'properties' => (object) [],
                ],
            ],
            [
                'name' => 'get_customer_dues',
                'description' => 'Get total receivable customer dues, unpaid invoice counts, and top customers with outstanding credit balances.',
                'input_schema' => [
                    'type' => 'object',
                    'properties' => (object) [],
                ],
            ],
            [
                'name' => 'get_attendance_summary',
                'description' => 'Get employee attendance breakdown (present, absent, half_day, paid_leave, unpaid_leave) for a specific date (YYYY-MM-DD).',
                'input_schema' => [
                    'type' => 'object',
                    'properties' => [
                        'date' => ['type' => 'string', 'description' => 'Date in YYYY-MM-DD format'],
                    ],
                    'required' => ['date'],
                ],
            ],
            [
                'name' => 'get_profit_and_loss',
                'description' => 'Get Profit & Loss summary (total sales revenue minus categorized expenses and net profit/loss) for a date range (YYYY-MM-DD). Admin / financial permission required.',
                'input_schema' => [
                    'type' => 'object',
                    'properties' => [
                        'start_date' => ['type' => 'string', 'description' => 'Start date in YYYY-MM-DD format'],
                        'end_date' => ['type' => 'string', 'description' => 'End date in YYYY-MM-DD format'],
                    ],
                    'required' => ['start_date', 'end_date'],
                ],
            ],
        ];
    }

    /**
     * Dispatch a requested tool call with strict per-module RBAC checks.
     *
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    public function execute(string $name, array $input, User $user): array
    {
        return match ($name) {
            'get_sales_summary' => $this->getSalesSummary($input, $user),
            'get_low_stock_materials' => $this->getLowStockMaterials($user),
            'get_finished_goods_stock' => $this->getFinishedGoodsStock($input, $user),
            'get_production_summary' => $this->getProductionSummary($input, $user),
            'get_supplier_dues' => $this->getSupplierDues($user),
            'get_customer_dues' => $this->getCustomerDues($user),
            'get_attendance_summary' => $this->getAttendanceSummary($input, $user),
            'get_profit_and_loss' => $this->getProfitAndLoss($input, $user),
            default => ['error' => "Unknown tool: {$name}"],
        };
    }

    private function denied(string $permission): array
    {
        return [
            'status' => 'access_denied',
            'error' => "Access Denied: You do not have the required permission ({$permission}) to view this information.",
        ];
    }

    /** @return array{0: string, 1: string} */
    private function normalizeDateRange(array $input): array
    {
        try {
            $start = Carbon::parse((string) ($input['start_date'] ?? today()->toDateString()))->toDateString();
            $end = Carbon::parse((string) ($input['end_date'] ?? $start))->toDateString();
        } catch (Throwable) {
            $start = today()->toDateString();
            $end = $start;
        }

        return $end < $start ? [$end, $start] : [$start, $end];
    }

    private function getSalesSummary(array $input, User $user): array
    {
        if (! $user->can('sales.view')) {
            return $this->denied('sales.view');
        }

        [$start, $end] = $this->normalizeDateRange($input);

        $query = Sale::whereBetween('sale_date', [$start, $end]);
        $total = round((float) (clone $query)->sum('total_amount'), 2);
        $paid = round((float) (clone $query)->sum('paid_amount'), 2);
        $count = (clone $query)->count();

        return [
            'period' => "{$start} to {$end}",
            'invoice_count' => $count,
            'total_sales' => $total,
            'total_paid' => $paid,
            'total_due' => round(max(0, $total - $paid), 2),
        ];
    }

    private function getLowStockMaterials(User $user): array
    {
        if (! $user->can('raw_materials.view')) {
            return $this->denied('raw_materials.view');
        }

        $items = RawMaterial::active()
            ->lowStock()
            ->orderByRaw('current_stock - reorder_level')
            ->limit(25)
            ->get(['name', 'sku', 'unit', 'current_stock', 'reorder_level']);

        return [
            'low_stock_count' => $items->count(),
            'materials' => $items->map(fn (RawMaterial $m) => [
                'name' => $m->name,
                'sku' => $m->sku,
                'current_stock' => (float) $m->current_stock,
                'reorder_level' => (float) $m->reorder_level,
                'unit' => $m->unit->value,
            ])->all(),
        ];
    }

    private function getFinishedGoodsStock(array $input, User $user): array
    {
        if (! $user->can('finished_products.view')) {
            return $this->denied('finished_products.view');
        }

        $search = trim((string) ($input['search'] ?? ''));

        $products = FinishedProduct::active()
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                        ->orWhere('sku', 'like', "%{$search}%")
                        ->orWhere('size', 'like', "%{$search}%")
                        ->orWhere('color', 'like', "%{$search}%");
                });
            })
            ->orderBy('name')
            ->limit(30)
            ->get(['name', 'sku', 'size', 'color', 'unit', 'current_stock', 'reorder_level', 'selling_price']);

        return [
            'count' => $products->count(),
            'total_units_in_stock' => round((float) $products->sum('current_stock'), 2),
            'products' => $products->map(fn (FinishedProduct $p) => [
                'name' => $p->name,
                'sku' => $p->sku,
                'size' => $p->size,
                'color' => $p->color,
                'current_stock' => (float) $p->current_stock,
                'unit' => $p->unit->value,
                'selling_price' => (float) $p->selling_price,
                'is_low_stock' => $p->isLowStock(),
            ])->all(),
        ];
    }

    private function getProductionSummary(array $input, User $user): array
    {
        if (! $user->can('production.view')) {
            return $this->denied('production.view');
        }

        [$start, $end] = $this->normalizeDateRange($input);

        $productions = DailyProduction::with('finishedProduct:id,name,sku,size,unit')
            ->whereBetween('production_date', [$start, $end])
            ->get();

        $byProduct = $productions->groupBy('finished_product_id')->map(fn ($rows) => [
            'product' => $rows->first()->finishedProduct->name,
            'sku' => $rows->first()->finishedProduct->sku,
            'size' => $rows->first()->finishedProduct->size,
            'produced' => round((float) $rows->sum('quantity'), 2),
            'rejected' => round((float) $rows->sum('rejected_quantity'), 2),
        ])->values()->all();

        $usages = MaterialUsage::with('rawMaterial:id,name,unit')
            ->whereBetween('usage_date', [$start, $end])
            ->get();

        $byMaterial = $usages->groupBy('raw_material_id')->map(fn ($rows) => [
            'material' => $rows->first()->rawMaterial->name,
            'quantity_used' => round((float) $rows->sum('quantity'), 2),
            'unit' => $rows->first()->rawMaterial->unit->value,
        ])->values()->all();

        return [
            'period' => "{$start} to {$end}",
            'total_produced' => round((float) $productions->sum('quantity'), 2),
            'total_rejected' => round((float) $productions->sum('rejected_quantity'), 2),
            'produced_by_product' => $byProduct,
            'materials_consumed' => $byMaterial,
        ];
    }

    private function getSupplierDues(User $user): array
    {
        if (! $user->can('reports.supplier_dues')) {
            return $this->denied('reports.supplier_dues');
        }

        $unpaid = Purchase::withDues()->with('supplier:id,name')->get();
        $grouped = $unpaid->groupBy('supplier_id')->map(fn ($rows) => [
            'supplier' => $rows->first()->supplier->name,
            'unpaid_invoices' => $rows->count(),
            'due_amount' => round((float) $rows->sum(fn (Purchase $p) => $p->due_amount), 2),
        ])->sortByDesc('due_amount')->values()->take(20)->all();

        return [
            'total_payable' => round((float) $unpaid->sum(fn (Purchase $p) => $p->due_amount), 2),
            'unpaid_invoices_count' => $unpaid->count(),
            'suppliers' => $grouped,
        ];
    }

    private function getCustomerDues(User $user): array
    {
        if (! $user->can('reports.sales_dues')) {
            return $this->denied('reports.sales_dues');
        }

        $unpaid = Sale::where('payment_status', '!=', 'paid')->with('customer:id,name')->get();
        $grouped = $unpaid->groupBy(fn (Sale $s) => $s->customer_id ?? 0)->map(fn ($rows) => [
            'customer' => $rows->first()->customer->name,
            'unpaid_invoices' => $rows->count(),
            'due_amount' => round((float) $rows->sum(fn (Sale $s) => $s->due_amount), 2),
        ])->sortByDesc('due_amount')->values()->take(20)->all();

        return [
            'total_receivable' => round((float) $unpaid->sum(fn (Sale $s) => $s->due_amount), 2),
            'unpaid_invoices_count' => $unpaid->count(),
            'customers' => $grouped,
        ];
    }

    private function getAttendanceSummary(array $input, User $user): array
    {
        if (! $user->can('attendance.view')) {
            return $this->denied('attendance.view');
        }

        try {
            $date = Carbon::parse((string) ($input['date'] ?? today()->toDateString()))->toDateString();
        } catch (Throwable) {
            $date = today()->toDateString();
        }

        $counts = Attendance::whereDate('attendance_date', $date)
            ->select('status', DB::raw('COUNT(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status');

        return [
            'date' => $date,
            'total_active_employees' => Employee::active()->count(),
            'present' => (int) ($counts[AttendanceStatus::Present->value] ?? 0),
            'half_day' => (int) ($counts[AttendanceStatus::HalfDay->value] ?? 0),
            'absent' => (int) ($counts[AttendanceStatus::Absent->value] ?? 0),
            'paid_leave' => (int) ($counts[AttendanceStatus::PaidLeave->value] ?? 0),
            'unpaid_leave' => (int) ($counts[AttendanceStatus::UnpaidLeave->value] ?? 0),
        ];
    }

    private function getProfitAndLoss(array $input, User $user): array
    {
        if (! $user->can('reports.profit_loss')) {
            return $this->denied('reports.profit_loss');
        }

        [$start, $end] = $this->normalizeDateRange($input);
        $pnl = $this->reportService->profitAndLoss($start, $end);

        return [
            'period' => "{$start} to {$end}",
            'total_sales_revenue' => $pnl['salesTotal'],
            'sales_collected' => $pnl['salesPaid'],
            'total_expenses' => $pnl['totalExpenses'],
            'net_profit_or_loss' => $pnl['netProfit'],
            'expenses_by_category' => $pnl['expensesByCategory']->map(fn ($c) => [
                'category' => $c->category_name,
                'amount' => round((float) $c->total_amount, 2),
            ])->all(),
        ];
    }
}
