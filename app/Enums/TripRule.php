<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Campo "Regra" da viagem.
 */
enum TripRule: string
{
    use HasOptions;

    case Tourism = 'tourism';
    case College = 'college';

    public function label(): string
    {
        return match ($this) {
            self::Tourism => 'Turismo',
            self::College => 'Faculdade',
        };
    }
}
