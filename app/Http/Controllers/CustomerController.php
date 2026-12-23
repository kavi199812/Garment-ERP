<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCustomerRequest;
use App\Http\Requests\UpdateCustomerRequest;
use App\Models\Customer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CustomerController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->string('search'));

        $customers = Customer::query()
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                        ->orWhere('company_name', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%");
                });
            })
            ->withSum('sales', 'total_amount')
            ->withSum('sales', 'paid_amount')
            ->withCount('sales')
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('customers.index', compact('customers', 'search'));
    }

    public function create(): View
    {
        return view('customers.create');
    }

    public function store(StoreCustomerRequest $request): RedirectResponse|\Illuminate\Http\JsonResponse
    {
        $customer = Customer::create($request->validated());

        if ($request->expectsJson()) {
            return response()->json([
                'id' => $customer->id,
                'name' => $customer->name,
                'phone' => $customer->phone,
            ], 201);
        }

        return redirect()
            ->route('customers.show', $customer)
            ->with('success', "Customer \"{$customer->name}\" created successfully.");
    }

    public function show(Customer $customer): View
    {
        $totalPurchased = (float) $customer->sales()->sum('total_amount');
        $totalPaid = (float) $customer->sales()->sum('paid_amount');
        $currentDue = round((float) $customer->opening_balance + $totalPurchased - $totalPaid, 2);

        $sales = $customer->sales()
            ->withCount('items')
            ->latest('sale_date')
            ->latest('id')
            ->paginate(12);

        return view('customers.show', compact('customer', 'totalPurchased', 'totalPaid', 'currentDue', 'sales'));
    }

    public function edit(Customer $customer): View
    {
        return view('customers.edit', compact('customer'));
    }

    public function update(UpdateCustomerRequest $request, Customer $customer): RedirectResponse
    {
        $customer->update($request->validated());

        return redirect()
            ->route('customers.show', $customer)
            ->with('success', "Customer \"{$customer->name}\" updated.");
    }

    public function destroy(Customer $customer): RedirectResponse
    {
        if ($customer->balanceDue() > 0) {
            return back()->with('error', 'Cannot delete a customer with an outstanding due balance.');
        }

        $name = $customer->name;
        $customer->delete();

        return redirect()
            ->route('customers.index')
            ->with('success', "Customer \"{$name}\" deleted.");
    }
}
