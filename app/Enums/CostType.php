<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

enum CostType: string
{
    use HasOptions;

    case Fuel = 'fuel';
    case Toll = 'toll';
    case Lodging = 'lodging';
    case Driver = 'driver';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Fuel => 'Combustível',
            self::Toll => 'Pedágio',
            self::Lodging => 'Hospedagem',
            self::Driver => 'Motorista',
            self::Other => 'Outros',
        };
    }
}
