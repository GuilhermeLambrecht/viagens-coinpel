<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;
use Illuminate\Support\Arr;

/**
 * Situação do contrato. O sistema muda de "Pendente" para "Pago" quando não falta receber nada.
 */
enum ContractStatus: string
{
    use HasOptions;

    /** Não é uma situação: são os pendentes com um pagamento vencido. */
    public const LATE_FILTER = 'late';

    /** Também não é: são os cancelados, ou de uma viagem cancelada, com dinheiro a devolver. */
    public const TO_REFUND_FILTER = 'to_refund';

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
     * Opções do filtro da lista.
     *
     * @return array<string, string>
     */
    public static function filterOptions(): array
    {
        return [...self::options(), self::LATE_FILTER => 'Atrasado', self::TO_REFUND_FILTER => 'A reembolsar'];
    }

    /**
     * Depois da venda, uma pessoa só pode cancelar.
     *
     * @return array<string, string>
     */
    public function nextOptions(): array
    {
        return Arr::only(self::options(), [$this->value, self::Canceled->value]);
    }
}
