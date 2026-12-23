<?php

namespace App\Http\Controllers;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Http\Requests\StorePurchaseRequest;
use App\Models\Purchase;
use App\Models\RawMaterial;
use App\Models\Supplier;
use App\Services\PurchaseService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PurchaseController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->only(['search', 'supplier_id', 'payment_status', 'from', 'to']);

        $query = Purchase::query()
            ->with(['supplier:id,name', 'creator:id,name'])
            ->withCount('items')
            ->when(! empty($filters['search']), function ($q) use ($filters) {
                $term = trim((string) $filters['search']);
                $q->where(function ($sub) use ($term) {
                    $sub->where('reference_no', 'like', "%{$term}%")
                        ->orWhere('supplier_invoice_no', 'like', "%{$term}%");
                });
            })
            ->when(! empty($filters['supplier_id']), fn ($q) => $q->where('supplier_id', $filters['supplier_id']))
            ->when(! empty($filters['payment_status']), fn ($q) => $q->where('payment_status', $filters['payment_status']))
            ->when(! empty($filters['from']), fn ($q) => $q->whereDate('purchase_date', '>=', $filters['from']))
            ->when(! empty($filters['to']), fn ($q) => $q->whereDate('purchase_date', '<=', $filters['to']));

        $summary = [
            'total' => (float) (clone $query)->sum('total_amount'),
            'paid' => (float) (clone $query)->sum('paid_amount'),
        ];
        $summary['due'] = round($summary['total'] - $summary['paid'], 2);

        $purchases = $query
            ->latest('purchase_date')
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        $suppliers = Supplier::orderBy('name')->get(['id', 'name']);
        $statuses = PaymentStatus::options();

        return view('purchases.index', compact('purchases', 'suppliers', 'statuses', 'filters', 'summary'));
    }

    public function create(PurchaseService $purchaseService): View
    {
        $suppliers = Supplier::active()->orderBy('name')->get(['id', 'name', 'company_name', 'phone']);
        $rawMaterials = RawMaterial::active()
            ->orderBy('name')
            ->get(['id', 'name', 'sku', 'unit', 'current_stock', 'average_cost'])
            ->map(fn ($m) => [
                'id' => $m->id,
                'name' => $m->name,
                'sku' => $m->sku,
                'unit' => $m->unit->value,
                'current_stock' => (float) $m->current_stock,
                'average_cost' => (float) $m->average_cost,
            ])
            ->values();

        $paymentMethods = PaymentMethod::options();
        $nextReferenceNo = $purchaseService->generateReferenceNo();

        return view('purchases.create', compact('suppliers', 'rawMaterials', 'paymentMethods', 'nextReferenceNo'));
    }

    public function store(StorePurchaseRequest $request, PurchaseService $purchaseService): RedirectResponse
    {
        $purchase = $purchaseService->createPurchase($request->validated());

        return redirect()
            ->route('purchases.show', $purchase)
            ->with('success', "Purchase invoice {$purchase->reference_no} saved and stock updated.");
    }

    public function show(Purchase $purchase): View
    {
        $purchase->load([
            'supplier',
            'items.rawMaterial',
            'payments.creator:id,name',
            'creator:id,name',
        ]);

        $paymentMethods = PaymentMethod::options();

        return view('purchases.show', compact('purchase', 'paymentMethods'));
    }

    public function print(Purchase $purchase): View
    {
        $purchase->load([
            'supplier',
            'items.rawMaterial',
            'payments',
            'creator:id,name',
        ]);

        return view('purchases.print', compact('purchase'));
    }

    public function destroy(Purchase $purchase, PurchaseService $purchaseService): RedirectResponse
    {
        $ref = $purchase->reference_no;
        $purchaseService->deletePurchase($purchase);

        return redirect()
            ->route('purchases.index')
            ->with('success', "Purchase invoice {$ref} deleted and stock/payments reversed.");
    }
}
