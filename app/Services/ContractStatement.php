<?php

namespace App\Services;

use App\Models\Concerns\FormatsPrice;
use App\Models\Contract;
use App\Models\Payment;
use Illuminate\Support\Collection;

/**
 * O que o comprovante de um contrato diz sobre o dinheiro: quanto custou, o que foi pago e o que falta pagar ou devolver.
 */
class ContractStatement
{
    use FormatsPrice;

    public function __construct(private Contract $contract) {}

    /**
     * Depois de um cancelamento, nada mais é cobrado, então só interessa o que já foi recebido.
     *
     * @return Collection<int, Payment>
     */
    public function payments(): Collection
    {
        return $this->contract->isCalledOff() ? $this->contract->payments->filter->isReceived() : $this->contract->payments;
    }

    /**
     * As contas, na ordem em que são lidas.
     *
     * @return array<string, string>
     */
    public function lines(): array
    {
        return [
            ...$this->purchase(),
            'Já pago' => $this->contract->formattedReceived(),
            ...$this->contract->isCalledOff() ? $this->settlement() : ['Falta pagar' => $this->toPay()],
        ];
    }

    /**
     * O contrato guarda o valor já com o desconto.
     *
     * @return array<string, string>
     */
    private function purchase(): array
    {
        $discount = $this->contract->discount > 0 ? [
            'Preço' => $this->formatPrice((float) $this->contract->price + (float) $this->contract->discount),
            'Desconto' => $this->contract->formattedDiscount(),
        ] : [];

        return [...$discount, 'Total' => $this->contract->formattedPrice()];
    }

    private function toPay(): string
    {
        return $this->formatPrice(round((float) $this->contract->price - (float) $this->contract->receivedAmount(), 2));
    }

    /**
     * O acerto de quem já tinha pago alguma coisa.
     *
     * @return array<string, string>
     */
    private function settlement(): array
    {
        if (! $this->contract->isSettling()) {
            return [];
        }

        return [
            'Multa' => $this->contract->formattedFee(),
            $this->refundLabel() => $this->contract->refund?->formattedAmount() ?? $this->contract->formattedRefund(),
        ];
    }

    /**
     * A multa pode ser tudo o que o cliente pagou.
     */
    private function refundLabel(): string
    {
        $refund = $this->contract->refund;

        return match (true) {
            $refund !== null => "Devolvido em {$refund->created_at->format('d/m/Y')}, {$refund->method->label()}",
            $this->contract->isToRefund() => 'Falta devolver',
            default => 'Nada a devolver',
        };
    }
}
