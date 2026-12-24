{{--
    O que o cliente vai comprar. Cada viagem é um grupo, com a passagem avulsa e os pacotes dela. A lotada aparece, mas não dá para escolher.
    O valor de cada opção é lido no SeatSale: "5" é a passagem avulsa da viagem 5, e "5-3" é o pacote 3 dela.
--}}
@php
    // Exemplo: "ChocoFest - 28/12/2026 (43 lugares livres)".
    $names = $trips->mapWithKeys(function ($trip) {
        $seats = match ($trip->seatsLeft()) {
            0 => 'lotada',
            1 => '1 lugar livre',
            default => "{$trip->seatsLeft()} lugares livres",
        };

        return [$trip->id => "{$trip->nameWithDate()} ({$seats})"];
    });

    $options = $trips->map(fn ($trip) => [
        'label' => $names[$trip->id],
        'disabled' => $trip->seatsLeft() === 0,
        'options' => $trip->packages
            ->mapWithKeys(fn ($package) => ["{$trip->id}-{$package->id}" => "{$package->name} - {$package->formattedPrice()}"])
            ->prepend("Passagem avulsa - {$trip->formattedTicketPrice()}", $trip->id),
    ]);

    // O valor que está na tela vai junto, para a venda não ser salva por outro se ele mudar no meio.
    $prices = $trips->mapWithKeys(fn ($trip) => [
        "{$trip->id}" => $trip->formattedTicketPrice(),
        ...$trip->packages->mapWithKeys(fn ($package) => ["{$trip->id}-{$package->id}" => $package->formattedPrice()]),
    ]);
@endphp

{{-- Fechado, o campo não mostra o nome do grupo. Por isso a viagem escolhida aparece embaixo. --}}
<div x-data="{
    purchase: {{ Js::from((string) old('purchase', $purchase)) }},
    trips: {{ Js::from($names) }},
    prices: {{ Js::from($prices) }},
    get trip() { return this.trips[this.purchase.split('-')[0]] },
}">
    <x-select
        name="purchase"
        label="Passagem ou pacote"
        :options="$options"
        :value="$purchase"
        :placeholder="$trips->isEmpty() ? 'Nenhuma viagem disponível' : 'Selecione'"
        required
        :autofocus="$client !== null"
        @change="purchase = $el.value"
    />
    <input type="hidden" name="seen_price" :value="prices[purchase]">
    <p x-show="trip" x-cloak x-text="`Viagem: ${trip}`" aria-live="polite" class="mt-[13px] text-sm leading-4 text-muted"></p>
</div>
