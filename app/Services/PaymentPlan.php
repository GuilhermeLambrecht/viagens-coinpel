<?php

namespace App\Services;

use App\Enums\ContractStatus;
use App\Enums\PaymentMethod;
use App\Models\Contract;
use App\Models\User;
use Carbon\CarbonInterface;

/**
 * Como o cliente paga uma compra: o desconto, a entrada, paga na hora, e as parcelas do que falta.
 * As contas são em centavos, para os pagamentos somarem sempre o valor do contrato.
 */
class PaymentPlan
{
    public const MAX_INSTALLMENTS = 12;

    private int $price;

    private int $discount;

    private int $downPayment;

    /**
     * @param  list<string>  $dueDates  O vencimento de cada parcela, no formato Y-m-d.
     * @param  CarbonInterface  $departure  A saída da viagem: ninguém viaja devendo.
     */
    public function __construct(string $price, ?string $discount, ?string $downPayment, private array $dueDates, private CarbonInterface $departure)
    {
        $this->price = $this->toCents($price);
        $this->discount = $this->toCents($discount);
        $this->downPayment = $this->toCents($downPayment);
    }

    /**
     * O que o cliente paga pela compra.
     */
    private function total(): int
    {
        return $this->price - $this->discount;
    }

    /**
     * O que fica para as parcelas.
     */
    private function rest(): int
    {
        return $this->total() - $this->downPayment;
    }

    public function hasDownPayment(): bool
    {
        return $this->downPayment > 0;
    }

    /**
     * O primeiro problema, com o campo em que ele aparece.
     *
     * @return array<string, string>
     */
    public function problem(): array
    {
        $count = count($this->dueDates);

        return match (true) {
            $this->total() < 0 => ['discount' => 'O desconto não pode passar do preço, '.$this->format($this->price).'.'],
            $this->rest() < 0 => ['down_payment' => 'A entrada não pode passar do total, '.$this->format($this->total()).'.'],
            $this->rest() === 0 => [],
            $count === 0 => ['due_dates' => 'Informe quando o cliente paga o que falta.'],
            $this->rest() < $count => ['due_dates' => 'O que falta é pouco para tantas parcelas.'],
            min($this->dueDates) < today()->toDateString(), max($this->dueDates) > $this->departure->toDateString() => [
                'due_dates' => "Cada parcela vence entre hoje e o dia da saída, {$this->departure->format('d/m/Y')}.",
            ],
            default => [],
        };
    }

    /**
     * @return array<string, mixed>
     */
    public function contractData(): array
    {
        return [
            'price' => $this->toAmount($this->total()),
            'discount' => $this->toAmount($this->discount),
            'status' => $this->rest() > 0 ? ContractStatus::Pending : ContractStatus::Paid,
        ];
    }

    /**
     * A venda já está no log, então só a entrada, que é dinheiro recebido, ganha uma linha própria.
     */
    public function savePayments(Contract $contract, ?PaymentMethod $method, User $receiver): void
    {
        $contract->payments()->createManyQuietly($this->installments());

        if ($this->hasDownPayment()) {
            $contract->payments()
                ->createQuietly(['amount' => $this->toAmount($this->downPayment), 'due_date' => today()])
                ->receive($method, $receiver);
        }
    }

    /**
     * Divide o que falta em partes iguais. Os centavos que sobram vão para as primeiras: R$ 100,00 em três são 33,34, 33,33 e 33,33.
     *
     * @return list<array<string, string>>
     */
    private function installments(): array
    {
        if ($this->rest() === 0) {
            return [];
        }

        $count = count($this->dueDates);

        return array_map(fn (string $dueDate, int $index) => [
            'amount' => $this->toAmount(intdiv($this->rest(), $count) + ($index < $this->rest() % $count ? 1 : 0)),
            'due_date' => $dueDate,
        ], $this->dueDates, array_keys($this->dueDates));
    }

    private function toCents(?string $amount): int
    {
        return (int) round((float) $amount * 100);
    }

    private function toAmount(int $cents): string
    {
        return number_format($cents / 100, 2, '.', '');
    }

    private function format(int $cents): string
    {
        return 'R$ '.number_format($cents / 100, 2, ',', '.');
    }
}
