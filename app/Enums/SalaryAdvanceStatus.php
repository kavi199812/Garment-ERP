<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

enum SalaryAdvanceStatus: string
{
    use HasOptions;

    case Pending = 'pending';
    case Approved = 'approved';
    case PartiallyRecovered = 'partially_recovered';
    case Recovered = 'recovered';
    case Rejected = 'rejected';
}
