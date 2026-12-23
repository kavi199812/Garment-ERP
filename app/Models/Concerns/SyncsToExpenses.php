<?php

namespace App\Models\Concerns;

use App\Models\Expense;
use Illuminate\Database\Eloquent\Relations\MorphMany;

/**
 * For documents that represent a cash outflow and are mirrored into `expenses`
 * (Payroll, SupplierPayment, SalaryAdvance) via expenses.reference_type / reference_id.
 */
trait SyncsToExpenses
{
    public function expenses(): MorphMany
    {
        return $this->morphMany(Expense::class, 'reference');
    }
}
