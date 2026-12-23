<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreSaleRequest;
use App\Models\Customer;
use App\Models\FinishedProduct;
use App\Services\SalesService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class PosController extends Controller
{
    public function create(SalesService $salesService): View
    {
        $products = FinishedProduct::active()
            ->orderBy('name')
            ->get(['id', 'name', 'sku', 'size', 'color', 'category', 'unit', 'selling_price', 'current_stock'])
            ->map(fn ($p) => [
                'id' => $p->id,
                'name' => $p->name,
                'sku' => $p->sku,
                'size' => $p->size,
                'color' => $p->color,
                'category' => $p->category,
                'unit' => $p->unit->value,
                'selling_price' => (float) $p->selling_price,
                'current_stock' => (float) $p->current_stock,
            ])
            ->values();

        $customers = Customer::active()->orderBy('name')->get(['id', 'name', 'phone']);
        $nextInvoiceNo = $salesService->generateInvoiceNo();

        return view('pos.create', compact('products', 'customers', 'nextInvoiceNo'));
    }

    public function store(StoreSaleRequest $request, SalesService $salesService): RedirectResponse
    {
        $sale = $salesService->createSale($request->validated());

        return redirect()
            ->route('sales.show', $sale)
            ->with('success', "Invoice {$sale->invoice_no} completed and stock deducted.");
    }
}
