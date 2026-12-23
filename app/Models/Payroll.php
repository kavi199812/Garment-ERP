<?php

namespace App\Models;

use App\Models\Concerns\LogsErpActivity;
use App\Enums\PaymentMethod;
use App\Enums\PayrollStatus;
use App\Models\Concerns\SyncsToExpenses;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Payroll extends Model
{
    use LogsErpActivity;

    protected string $activityLogName = 'payroll';

    use SyncsToExpenses;

    protected $fillable = [
        'employee_id', 'period_start', 'period_end',
        'working_days', 'present_days', 'absent_days', 'half_days',
        'paid_leave_days', 'unpaid_leave_days', 'overtime_hours',
        'basic_salary', 'earned_salary', 'overtime_amount', 'bonus', 'allowances',
        'gross_salary', 'advance_deduction', 'other_deductions', 'net_salary', 'paid_amount',
        'status', 'payment_date', 'payment_method', 'notes', 'generated_by', 'paid_by',
    ];

    protected function casts(): array
    {
        return [
            'period_start' => 'date',
            'period_end' => 'date',
            'payment_date' => 'date',
            'working_days' => 'integer',
            'present_days' => 'decimal:1',
            'absent_days' => 'decimal:1',
            'half_days' => 'decimal:1',
            'paid_leave_days' => 'decimal:1',
            'unpaid_leave_days' => 'decimal:1',
            'overtime_hours' => 'decimal:2',
            'basic_salary' => 'decimal:2',
            'earned_salary' => 'decimal:2',
            'overtime_amount' => 'decimal:2',
            'bonus' => 'decimal:2',
            'allowances' => 'decimal:2',
            'gross_salary' => 'decimal:2',
            'advance_deduction' => 'decimal:2',
            'other_deductions' => 'decimal:2',
            'net_salary' => 'decimal:2',
            'paid_amount' => 'decimal:2',
            'status' => PayrollStatus::class,
            'payment_method' => PaymentMethod::class,
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function generator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'generated_by');
    }

    public function payer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'paid_by');
    }

    /** Advances recovered in this payroll, with the deducted amount on the pivot. */
    public function advanceDeductions(): BelongsToMany
    {
        return $this->belongsToMany(SalaryAdvance::class, 'payroll_advance_deductions')
            ->withPivot('amount')
            ->withTimestamps();
    }

    protected function dueAmount(): Attribute
    {
        return Attribute::get(fn () => round((float) $this->net_salary - (float) $this->paid_amount, 2));
    }

    /** Total payable worked days: present (1.0) + half_day (0.5). */
    protected function totalDaysWorked(): Attribute
    {
        return Attribute::get(fn () => round((float) $this->present_days + ((float) $this->half_days * 0.5), 2));
    }

    public function isLocked(): bool
    {
        return in_array($this->status, [PayrollStatus::Paid, PayrollStatus::PartiallyPaid, PayrollStatus::Cancelled], true);
    }
}
