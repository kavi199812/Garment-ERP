<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

enum StockDirection: string
{
    use HasOptions;

    case In = 'in';
    case Out = 'out';
}
