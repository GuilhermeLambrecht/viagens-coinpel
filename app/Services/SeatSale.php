<?php

namespace App\Services;

use App\Models\Contract;
use App\Models\Package;
use App\Models\Trip;
use Illuminate\Support\Collection;

/**
 * A venda de um lugar em uma viagem, por passagem avulsa ou por pacote: o que está à venda, para quem e por quanto.
 */
class SeatSale
{
    private function __construct(private Trip $trip, private ?Package $package) {}

    /**
     * Lê a opção escolhida, no formato do option(). Volta null se ela não está à venda.
     */
    public static function find(string $option): ?self
    {
        if (! preg_match('/^[0-9]{1,18}(-[0-9]{1,18})?$/D', $option)) {
            return null;
        }

        [$tripId, $packageId] = explode('-', $option) + [1 => null];

        $trip = Trip::upcoming()->find($tripId);
        $package = $trip?->packages()->find($packageId);

        return ! $trip || ($packageId !== null && ! $package) ? null : new self($trip, $package);
    }

    /**
     * O que dá para comprar em uma viagem: a passagem avulsa e cada pacote.
     *
     * @return Collection<int|string, self>
     */
    public static function allOf(Trip $trip): Collection
    {
        return collect([null, ...$trip->packages])
            ->map(fn (?Package $package) => new self($trip, $package))
            ->keyBy(fn (self $sale) => $sale->option());
    }

    /**
     * "5" é a passagem avulsa da viagem 5, e "5-3" é o pacote 3 dela.
     */
    private function option(): string
    {
        return $this->package ? "{$this->trip->id}-{$this->package->id}" : (string) $this->trip->id;
    }

    public function name(): string
    {
        return $this->package->name ?? Contract::SINGLE_TICKET;
    }

    public function price(): string
    {
        return $this->package ? $this->package->formattedPrice() : $this->trip->formattedTicketPrice();
    }

    private function amount(): string
    {
        return $this->package->price ?? $this->trip->ticket_price;
    }

    /**
     * O que o cliente precisa saber antes de comprar. A tela mostra estes dados e os devolve junto com a venda.
     *
     * @return array<string, string>
     */
    public function offer(): array
    {
        return [
            'Saída' => $this->trip->departure_at->format('d/m/Y H:i'),
            'Chegada' => $this->trip->arrival_at->format('d/m/Y H:i'),
            'Rota' => "{$this->trip->origin} para {$this->trip->destination}",
            ...$this->package ? ['Inclui' => $this->package->items->map->label()->join(', ')] : [],
            'Valor' => $this->price(),
        ];
    }

    /**
     * Cada contrato vale por uma pessoa, então o cliente não compra a mesma viagem duas vezes.
     */
    public function clientProblem(int $clientId): ?string
    {
        return $this->trip->soldSeats()->where('client_id', $clientId)->exists() ? 'Este cliente já tem outro contrato nesta viagem.' : null;
    }

    public function seatsProblem(): ?string
    {
        return $this->trip->seatsLeft() === 0 ? "A viagem {$this->trip->name} não tem mais lugares." : null;
    }

    /**
     * A viagem ou o pacote pode mudar enquanto a venda é feita, e o cliente ouviu o que estava na tela.
     *
     * @param  array<mixed>  $seen  O offer() que a tela mostrava.
     */
    public function changeProblem(array $seen): ?string
    {
        $changes = collect($this->offer())
            ->reject(fn (string $value, string $label) => ($seen[$label] ?? null) === $value)
            ->map(fn (string $value, string $label) => "{$label}: {$value}");

        return $changes->isEmpty() ? null : "Mudou durante a venda: {$changes->join('; ')}. Confira com o cliente e salve de novo.";
    }

    /**
     * Como o cliente vai pagar. O valor é copiado para o contrato, então não muda se o pacote ou a passagem mudar de preço depois.
     *
     * @param  list<string>  $dueDates
     */
    public function paymentPlan(?string $discount, ?string $downPayment, array $dueDates): PaymentPlan
    {
        return new PaymentPlan($this->amount(), $discount, $downPayment, $dueDates, $this->trip->departure_at);
    }

    /**
     * O que a tela usa para dividir os pagamentos: o preço em centavos e o último dia para pagar.
     *
     * @return array{price: int, lastDay: string}
     */
    public function paymentTerms(): array
    {
        return [
            'price' => (int) round((float) $this->amount() * 100),
            'lastDay' => $this->trip->departure_at->toDateString(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function contractData(): array
    {
        return ['trip_id' => $this->trip->id, 'package_id' => $this->package?->id];
    }
}
