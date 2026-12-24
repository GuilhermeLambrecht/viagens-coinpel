<?php

namespace App\Services;

use App\Models\Package;
use App\Models\Trip;

/**
 * A venda de um lugar em uma viagem, por passagem avulsa ou por pacote: o que está à venda, para quem e por quanto.
 */
class SeatSale
{
    private function __construct(private Trip $trip, private ?Package $package) {}

    /**
     * Lê a opção escolhida: "5" é a passagem avulsa da viagem 5, e "5-3" é o pacote 3 dela. Volta null se ela não está à venda.
     */
    public static function find(string $option): ?self
    {
        [$tripId, $packageId] = explode('-', $option) + [1 => null];

        $trip = Trip::upcoming()->find($tripId);
        $package = $trip?->packages()->find($packageId);

        return ! $trip || ($packageId && ! $package) ? null : new self($trip, $package);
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
     * O valor pode mudar enquanto a venda é feita, e o cliente ouviu o antigo.
     */
    public function priceProblem(?string $seenPrice): ?string
    {
        $price = $this->package ? $this->package->formattedPrice() : $this->trip->formattedTicketPrice();

        return $seenPrice === null || $seenPrice === $price ? null : "O valor mudou para {$price} durante a venda. Confira com o cliente e salve de novo.";
    }

    /**
     * O valor é copiado para o contrato, então não muda se o pacote ou a passagem mudar de preço depois.
     *
     * @return array<string, mixed>
     */
    public function contractData(): array
    {
        return [
            'trip_id' => $this->trip->id,
            'package_id' => $this->package?->id,
            'price' => $this->package->price ?? $this->trip->ticket_price,
        ];
    }
}
