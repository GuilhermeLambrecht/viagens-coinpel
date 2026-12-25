<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Como o cliente pagou.
 */
enum PaymentMethod: string
{
    use HasOptions;

    case Pix = 'pix';
    case Card = 'card';
    case Cash = 'cash';

    public function label(): string
    {
        return match ($this) {
            self::Pix => 'Pix',
            self::Card => 'Cartão',
            self::Cash => 'Dinheiro',
        };
    }
}
