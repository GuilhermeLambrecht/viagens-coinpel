<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

enum VehicleType: string
{
    use HasOptions;

    case Coach = 'coach';
    case CityBus = 'city_bus';
    case Minibus = 'minibus';
    case Van = 'van';

    public function label(): string
    {
        return match ($this) {
            self::Coach => 'Ônibus Rodoviário',
            self::CityBus => 'Ônibus Urbano',
            self::Minibus => 'Micro-ônibus',
            self::Van => 'Van',
        };
    }

    /**
     * Nome usado na lista, onde o Figma mostra só "Ônibus" ou "Van".
     */
    public function shortLabel(): string
    {
        return match ($this) {
            self::Coach, self::CityBus => 'Ônibus',
            default => $this->label(),
        };
    }
}
