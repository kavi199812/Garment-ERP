<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

enum UnitOfMeasure: string
{
    use HasOptions;

    case Piece = 'piece';
    case Meter = 'meter';
    case Yard = 'yard';
    case Kg = 'kg';
    case Gram = 'gram';
    case Roll = 'roll';
    case Dozen = 'dozen';
    case Box = 'box';
    case Liter = 'liter';
    case Cone = 'cone';
}
