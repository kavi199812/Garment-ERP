<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

enum PayrollStatus: string
{
    use HasOptions;

    case Draft = 'draft';
    case Finalized = 'finalized';
    case PartiallyPaid = 'partially_paid';
    case Paid = 'paid';
    case Cancelled = 'cancelled';
}
