<?php

namespace App\Services;

use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\Payroll;
use App\Models\SupplierPayment;
use Illuminate\Database\Eloquent\Model;

class ExpenseSyncService
{
    /**
     * Mirror a supplier payment into the expenses ledger under the "Raw Materials" category.
     */
    public function syncSupplierPayment(SupplierPayment $payment): Expense
    {
        $payment->loadMissing(['supplier', 'purchase']);

        $category = ExpenseCategory::bySlug(ExpenseCategory::RAW_MATERIALS);
        $supplierName = $payment->supplier?->name ?? 'Supplier';
        $refSuffix = $payment->purchase ? " ({$payment->purchase->reference_no})" : '';

        return Expense::create([
            'expense_category_id' => $category->id,
            'expense_date' => $payment->payment_date,
            'amount' => $payment->amount,
            'payment_method' => $payment->payment_method,
            'title' => "Supplier Payment — {$supplierName}{$refSuffix}",
            'description' => $payment->notes,
            'reference_type' => $payment->getMorphClass(),
            'reference_id' => $payment->getKey(),
        ]);
    }

    /**
     * Mirror a paid payroll into the expenses ledger under the "Salaries" category.
     */
    public function syncPayroll(Payroll $payroll): Expense
    {
        $payroll->loadMissing('employee');

        $category = ExpenseCategory::bySlug(ExpenseCategory::SALARIES);
        $employeeName = $payroll->employee?->name ?? 'Employee';
        $monthLabel = $payroll->period_start->format('M Y');

        return Expense::create([
            'expense_category_id' => $category->id,
            'expense_date' => $payroll->payment_date ?? today(),
            'amount' => $payroll->paid_amount,
            'payment_method' => $payroll->payment_method ?? 'cash',
            'title' => "Salary Payment — {$employeeName} ({$monthLabel})",
            'description' => $payroll->notes,
            'reference_type' => $payroll->getMorphClass(),
            'reference_id' => $payroll->getKey(),
        ]);
    }

    /**
     * Remove auto-synced expense entries when their source payment is reversed or deleted.
     */
    public function removeForReference(Model $reference): void
    {
        Expense::query()
            ->where('reference_type', $reference->getMorphClass())
            ->where('reference_id', $reference->getKey())
            ->delete();
    }
}
