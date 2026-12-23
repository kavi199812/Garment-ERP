<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

enum SalaryType: string
{
    use HasOptions;

    case Monthly = 'monthly';
    case Daily = 'daily';
    case PieceRate = 'piece_rate';
}
