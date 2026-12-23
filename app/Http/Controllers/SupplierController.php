<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreSupplierRequest;
use App\Http\Requests\UpdateSupplierRequest;
use App\Models\Supplier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SupplierController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->string('search'));

        $suppliers = Supplier::query()
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                        ->orWhere('company_name', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%");
                });
            })
            ->withSum('purchases', 'total_amount')
            ->withSum('payments', 'amount')
            ->withCount('purchases')
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('suppliers.index', compact('suppliers', 'search'));
    }

    public function create(): View
    {
        return view('suppliers.create');
    }

    public function store(StoreSupplierRequest $request): RedirectResponse|\Illuminate\Http\JsonResponse
    {
        $supplier = Supplier::create($request->validated());

        if ($request->expectsJson()) {
            return response()->json([
                'id' => $supplier->id,
                'name' => $supplier->name,
                'company_name' => $supplier->company_name,
                'phone' => $supplier->phone,
            ], 201);
        }

        return redirect()
            ->route('suppliers.show', $supplier)
            ->with('success', "Supplier \"{$supplier->name}\" created successfully.");
    }

    public function show(Supplier $supplier): View
    {
        $totalPurchased = (float) $supplier->purchases()->sum('total_amount');
        $totalPaid = (float) $supplier->payments()->sum('amount');
        $currentDue = round((float) $supplier->opening_balance + $totalPurchased - $totalPaid, 2);

        $purchases = $supplier->purchases()
            ->withCount('items')
            ->latest('purchase_date')
            ->latest('id')
            ->paginate(10, ['*'], 'purchases_page');

        $payments = $supplier->payments()
            ->with(['purchase:id,reference_no', 'creator:id,name'])
            ->latest('payment_date')
            ->latest('id')
            ->paginate(10, ['*'], 'payments_page');

        return view('suppliers.show', compact(
            'supplier',
            'totalPurchased',
            'totalPaid',
            'currentDue',
            'purchases',
            'payments',
        ));
    }

    public function edit(Supplier $supplier): View
    {
        return view('suppliers.edit', compact('supplier'));
    }

    public function update(UpdateSupplierRequest $request, Supplier $supplier): RedirectResponse
    {
        $supplier->update($request->validated());

        return redirect()
            ->route('suppliers.show', $supplier)
            ->with('success', "Supplier \"{$supplier->name}\" updated successfully.");
    }

    public function destroy(Supplier $supplier): RedirectResponse
    {
        if ($supplier->balanceDue() > 0) {
            return back()->with('error', 'Cannot delete a supplier with an outstanding due balance.');
        }

        $name = $supplier->name;
        $supplier->delete();

        return redirect()
            ->route('suppliers.index')
            ->with('success', "Supplier \"{$name}\" deleted.");
    }
}
