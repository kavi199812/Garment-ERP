<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

enum AttendanceSource: string
{
    use HasOptions;

    case Biometric = 'biometric';
    case Manual = 'manual';
}
