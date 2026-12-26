<?php

namespace App\Services;

use App\Enums\TripStatus;
use App\Models\Concerns\FormatsPrice;
use App\Models\Trip;
use Illuminate\Support\Collection;

/**
 * As contas de uma ou mais viagens. O recebido é o que fica com a agência: os pagamentos de quem vai viajar e as multas de quem desistiu.
 * O resto do que foi pago em um contrato ou em uma viagem que foi cancelada é do cliente, mesmo que ainda falte devolver.
 */
class TripBalance
{
    use FormatsPrice;

    private function __construct(private float $received, private float $toReceive, private float $costs) {}

    /**
     * @param  Collection<int, Trip>  $trips  Buscadas com withBalance().
     */
    public static function of(Collection $trips): self
    {
        $happening = $trips->where('status', '!=', TripStatus::Canceled);

        return new self(
            received: $happening->sum('paid_amount') + $trips->sum('fees_amount'),
            toReceive: $happening->sum('pending_amount'),
            costs: $trips->sum('costs_amount'),
        );
    }

    public function received(): string
    {
        return $this->formatPrice($this->received);
    }

    public function toReceive(): string
    {
        return $this->formatPrice($this->toReceive);
    }

    public function costs(): string
    {
        return $this->formatPrice($this->costs);
    }

    public function profit(): string
    {
        return $this->formatPrice($this->result());
    }

    public function isLoss(): bool
    {
        return $this->result() < 0;
    }

    /**
     * Sem movimento, o mês aparece apagado nas Estatísticas.
     */
    public function isEmpty(): bool
    {
        return $this->received === 0.0 && $this->costs === 0.0;
    }

    /**
     * Arredondado, porque a conta com casas decimais pode deixar uma sobra menor que um centavo.
     */
    private function result(): float
    {
        return round($this->received - $this->costs, 2);
    }
}
