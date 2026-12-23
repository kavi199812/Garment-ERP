<?php

namespace App\Http\Controllers;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Http\Requests\CollectSalePaymentRequest;
use App\Models\Customer;
use App\Models\Sale;
use App\Services\SalesService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SaleController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->only(['search', 'customer_id', 'payment_status', 'from', 'to']);

        $query = Sale::query()
            ->with(['customer:id,name', 'creator:id,name'])
            ->withCount('items')
            ->when(! empty($filters['search']), fn ($q) => $q->where('invoice_no', 'like', '%'.trim($filters['search']).'%'))
            ->when(! empty($filters['customer_id']), fn ($q) => $q->where('customer_id', $filters['customer_id']))
            ->when(! empty($filters['payment_status']), fn ($q) => $q->where('payment_status', $filters['payment_status']))
            ->when(! empty($filters['from']), fn ($q) => $q->whereDate('sale_date', '>=', $filters['from']))
            ->when(! empty($filters['to']), fn ($q) => $q->whereDate('sale_date', '<=', $filters['to']));

        $summary = [
            'total' => (float) (clone $query)->sum('total_amount'),
            'paid' => (float) (clone $query)->sum('paid_amount'),
        ];
        $summary['due'] = round(max(0, $summary['total'] - $summary['paid']), 2);

        $sales = $query->latest('sale_date')->latest('id')->paginate(15)->withQueryString();
        $customers = Customer::orderBy('name')->get(['id', 'name']);
        $statuses = PaymentStatus::options();

        return view('sales.index', compact('sales', 'customers', 'statuses', 'filters', 'summary'));
    }

    public function show(Sale $sale): View
    {
        $sale->load(['customer', 'items.finishedProduct', 'creator:id,name']);
        $paymentMethods = PaymentMethod::options();

        return view('sales.show', compact('sale', 'paymentMethods'));
    }

    public function collectPayment(
        CollectSalePaymentRequest $request,
        Sale $sale,
        SalesService $salesService,
    ): RedirectResponse {
        $data = $request->validated();

        $salesService->collectPayment(
            sale: $sale,
            amount: (float) $data['amount'],
            paymentMethod: $data['payment_method'],
            notes: $data['notes'] ?? null,
        );

        return back()->with('success', 'Collected '.number_format((float) $data['amount'], 2)." for {$sale->invoice_no}.");
    }

    public function print(Request $request, Sale $sale): View
    {
        $sale->load(['customer', 'items.finishedProduct', 'creator:id,name']);
        $format = $request->string('format')->toString() === 'thermal' ? 'thermal' : 'a4';

        return view('sales.print', compact('sale', 'format'));
    }

    public function destroy(Sale $sale, SalesService $salesService): RedirectResponse
    {
        $inv = $sale->invoice_no;
        $salesService->deleteSale($sale);

        return redirect()
            ->route('sales.index')
            ->with('success', "Invoice {$inv} deleted and finished goods stock restored.");
    }
}
