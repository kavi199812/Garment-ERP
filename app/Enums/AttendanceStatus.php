<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

enum AttendanceStatus: string
{
    use HasOptions;

    case Present = 'present';
    case Absent = 'absent';
    case HalfDay = 'half_day';
    case PaidLeave = 'paid_leave';
    case UnpaidLeave = 'unpaid_leave';
}
