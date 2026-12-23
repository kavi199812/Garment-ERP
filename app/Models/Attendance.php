<?php

namespace App\Models;

use App\Enums\AttendanceSource;
use App\Enums\AttendanceStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Attendance extends Model
{
    protected $fillable = [
        'employee_id', 'attendance_date', 'status', 'check_in', 'check_out',
        'worked_minutes', 'late_minutes', 'overtime_minutes', 'source',
        'remarks', 'recorded_by',
    ];

    protected function casts(): array
    {
        return [
            'attendance_date' => 'date',
            'status' => AttendanceStatus::class,
            'source' => AttendanceSource::class,
            'worked_minutes' => 'integer',
            'late_minutes' => 'integer',
            'overtime_minutes' => 'integer',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    /** Payable day weight used by payroll: present / paid leave = 1, half day = 0.5, otherwise 0. */
    public function payableDays(): float
    {
        return match ($this->status) {
            AttendanceStatus::Present, AttendanceStatus::PaidLeave => 1.0,
            AttendanceStatus::HalfDay => 0.5,
            default => 0.0,
        };
    }

    public function scopeForPeriod(Builder $query, string $from, string $to): Builder
    {
        return $query->whereBetween('attendance_date', [$from, $to]);
    }

    public function scopeLeaves(Builder $query): Builder
    {
        return $query->whereIn('status', [AttendanceStatus::PaidLeave, AttendanceStatus::UnpaidLeave]);
    }
}
