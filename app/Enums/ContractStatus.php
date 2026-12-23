<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Situação do contrato.
 */
enum ContractStatus: string
{
    use HasOptions;

    case Pending = 'pending';
    case Paid = 'paid';
    case Canceled = 'canceled';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pendente',
            self::Paid => 'Pago',
            self::Canceled => 'Cancelado',
        };
    }
}
