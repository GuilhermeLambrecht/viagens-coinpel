<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;
use Illuminate\Support\Arr;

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

    /**
     * Uma venda nova não começa cancelada.
     *
     * @return array<string, string>
     */
    public static function saleOptions(): array
    {
        return Arr::except(self::options(), self::Canceled->value);
    }
}
