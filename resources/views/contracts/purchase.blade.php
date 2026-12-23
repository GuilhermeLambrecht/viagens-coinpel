{{--
    O que o cliente vai comprar. Cada viagem é um grupo, com a passagem avulsa e os pacotes dela.
    O valor de cada opção é lido no ContractRequest: "5" é a passagem avulsa da viagem 5, e "5-3" é o pacote 3 dela.
--}}
@php
    $options = $trips->map(fn ($trip) => [
        'label' => $trip->nameWithDate(),
        'options' => $trip->packages
            ->mapWithKeys(fn ($package) => ["{$trip->id}-{$package->id}" => "{$package->name} - {$package->formattedPrice()}"])
            ->prepend("Passagem avulsa - {$trip->formattedTicketPrice()}", $trip->id),
    ]);
@endphp

{{-- Fechado, o campo não mostra o nome do grupo. Por isso a viagem escolhida aparece embaixo. --}}
<div x-data="{
    purchase: {{ Js::from((string) old('purchase')) }},
    trips: {{ Js::from($trips->mapWithKeys(fn ($trip) => [$trip->id => $trip->nameWithDate()])) }},
    get trip() { return this.trips[this.purchase.split('-')[0]] },
}">
    <x-select
        name="purchase"
        label="Passagem ou pacote"
        :options="$options"
        :placeholder="$trips->isEmpty() ? 'Nenhuma viagem disponível' : 'Selecione'"
        required
        @change="purchase = $el.value"
    />
    <p x-show="trip" x-cloak x-text="`Viagem: ${trip}`" aria-live="polite" class="mt-[13px] text-sm leading-4 text-muted"></p>
</div>
