<?php

namespace App\Http\Controllers;

use App\Enums\PaymentMethod;
use App\Http\Requests\StoreExpenseRequest;
use App\Http\Requests\UpdateExpenseRequest;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ExpenseController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->only(['expense_category_id', 'source', 'from', 'to']);
        $canViewPayroll = $request->user()?->can('payroll.view') ?? false;

        $query = Expense::query()
            ->with(['category:id,name,slug', 'creator:id,name'])
            ->when(! $canViewPayroll, function ($q) {
                $q->where(function ($sub) {
                    $sub->whereNull('reference_type')->orWhere('reference_type', '!=', 'payroll');
                });
            })
            ->when(! empty($filters['expense_category_id']), fn ($q) => $q->where('expense_category_id', $filters['expense_category_id']))
            ->when(($filters['source'] ?? '') === 'manual', fn ($q) => $q->manual())
            ->when(($filters['source'] ?? '') === 'payroll' && $canViewPayroll, fn ($q) => $q->where('reference_type', 'payroll'))
            ->when(($filters['source'] ?? '') === 'supplier_payment', fn ($q) => $q->where('reference_type', 'supplier_payment'))
            ->when(! empty($filters['from']), fn ($q) => $q->whereDate('expense_date', '>=', $filters['from']))
            ->when(! empty($filters['to']), fn ($q) => $q->whereDate('expense_date', '<=', $filters['to']));

        $totalAmount = round((float) (clone $query)->sum('amount'), 2);
        $expenses = $query->latest('expense_date')->latest('id')->paginate(15)->withQueryString();

        $categories = ExpenseCategory::active()
            ->when(! $canViewPayroll, fn ($q) => $q->where('slug', '!=', ExpenseCategory::SALARIES))
            ->orderBy('name')
            ->get(['id', 'name', 'slug']);

        return view('expenses.index', compact('expenses', 'categories', 'filters', 'totalAmount', 'canViewPayroll'));
    }

    public function create(): View
    {
        $categories = ExpenseCategory::active()
            ->where('is_system', false)
            ->orderBy('name')
            ->get(['id', 'name']);

        $paymentMethods = PaymentMethod::options();

        return view('expenses.create', compact('categories', 'paymentMethods'));
    }

    public function store(StoreExpenseRequest $request): RedirectResponse
    {
        Expense::create($request->validated() + [
            'reference_type' => 'manual',
            'reference_id' => null,
        ]);

        return redirect()
            ->route('expenses.index')
            ->with('success', 'Manual expense recorded.');
    }

    public function edit(Expense $expense): View|RedirectResponse
    {
        if ($expense->isAutoSynced()) {
            return redirect()
                ->route('expenses.index')
                ->with('error', 'Auto-synced expenses (Payroll / Supplier Payments) cannot be edited directly. Update them in their source module.');
        }

        $categories = ExpenseCategory::active()->where('is_system', false)->orderBy('name')->get(['id', 'name']);
        $paymentMethods = PaymentMethod::options();

        return view('expenses.edit', compact('expense', 'categories', 'paymentMethods'));
    }

    public function update(UpdateExpenseRequest $request, Expense $expense): RedirectResponse
    {
        if ($expense->isAutoSynced()) {
            return redirect()
                ->route('expenses.index')
                ->with('error', 'Auto-synced expenses cannot be modified directly.');
        }

        $expense->update($request->validated());

        return redirect()
            ->route('expenses.index')
            ->with('success', 'Expense updated.');
    }

    public function destroy(Expense $expense): RedirectResponse
    {
        if ($expense->isAutoSynced()) {
            return back()->with('error', 'Auto-synced expenses cannot be deleted here. Reverse the payment in Purchases or Payroll instead.');
        }

        $title = $expense->title;
        $amount = number_format((float) $expense->amount, 2);
        $expense->delete();

        activity('expenses')
            ->performedOn($expense)
            ->event('deleted')
            ->withProperties([
                'title' => $title,
                'amount' => (float) $expense->amount,
                'ip_address' => request()?->ip(),
            ])
            ->log("Deleted Manual Expense \"{$title}\" (Amount: {$amount})");

        return redirect()
            ->route('expenses.index')
            ->with('success', 'Manual expense deleted.');
    }
}
