<?php
namespace App\Enums;

enum FuelType: string
{
    case Regular = 'regular';
    case Premium = 'premium';
    case Diesel = 'diesel';
    case Lpg = 'lpg';

    public function label(): string
    {
        return __($this === self::Lpg ? 'LPG' : $this->name);
    }
}
