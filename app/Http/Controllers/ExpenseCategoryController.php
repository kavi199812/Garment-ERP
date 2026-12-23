<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreExpenseCategoryRequest;
use App\Http\Requests\UpdateExpenseCategoryRequest;
use App\Models\ExpenseCategory;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class ExpenseCategoryController extends Controller
{
    public function index(): View
    {
        $categories = ExpenseCategory::withCount('expenses')->orderBy('name')->get();

        return view('expense-categories.index', compact('categories'));
    }

    public function store(StoreExpenseCategoryRequest $request): RedirectResponse
    {
        $cat = ExpenseCategory::create($request->validated() + ['is_system' => false, 'is_active' => true]);

        return back()->with('success', "Expense category \"{$cat->name}\" added.");
    }

    public function update(UpdateExpenseCategoryRequest $request, ExpenseCategory $expenseCategory): RedirectResponse
    {
        $expenseCategory->update($request->validated());

        return back()->with('success', "Expense category \"{$expenseCategory->name}\" updated.");
    }

    public function destroy(ExpenseCategory $expenseCategory): RedirectResponse
    {
        if ($expenseCategory->is_system) {
            return back()->with('error', 'System expense categories cannot be deleted.');
        }

        if ($expenseCategory->expenses()->exists()) {
            return back()->with('error', 'Cannot delete a category that already has expenses.');
        }

        $name = $expenseCategory->name;
        $expenseCategory->delete();

        return back()->with('success', "Expense category \"{$name}\" deleted.");
    }
}
