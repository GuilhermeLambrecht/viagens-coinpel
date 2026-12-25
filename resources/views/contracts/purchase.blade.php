{{--
    O que o cliente vai comprar. Cada viagem é um grupo, com a passagem avulsa e os pacotes dela. A lotada aparece, mas não dá para escolher.
--}}
@php
    $seats = fn ($trip) => match ($trip->seatsLeft()) {
        0 => 'lotada',
        1 => '1 lugar livre',
        default => "{$trip->seatsLeft()} lugares livres",
    };

    // Exemplo: "ChocoFest - 28/12/2026 08:00, veículo 202 (43 lugares livres)".
    $options = $trips->map(fn ($trip) => [
        'label' => "{$trip->fullName()} ({$seats($trip)})",
        'disabled' => $trip->seatsLeft() === 0,
        'options' => App\Services\SeatSale::allOf($trip)->map(fn ($sale) => "{$sale->name()} - {$sale->price()}"),
    ]);

    $summaries = $trips->mapWithKeys(fn ($trip) => App\Services\SeatSale::allOf($trip)->map(fn ($sale) => [
        'trip' => "{$trip->name}, veículo {$trip->vehicle->prefix} ({$seats($trip)})",
        'offer' => $sale->offer(),
    ]));

    // Depois de a página vencer, a venda volta sem ter sido conferida. Vai o que ela mostrava antes, para o que mudou ser avisado ao salvar.
    $unchecked = $errors->isEmpty() ? ['purchase' => old('purchase'), 'seen' => old('seen')] : null;
@endphp

{{-- O navegador pode trazer a opção de volta sozinho, ao voltar para a página. Por isso ela é lida do próprio campo. --}}
<div
    x-data="{
        purchase: '',
        summaries: {{ Js::from($summaries) }},
        unchecked: {{ Js::from($unchecked) }},
        get summary() { return this.summaries[this.purchase] },
        get seen() { return this.purchase === this.unchecked?.purchase ? this.unchecked.seen : null },
    }"
    x-init="purchase = $refs.purchase.value"
    @pageshow.window="purchase = $refs.purchase.value"
>
    <x-select
        name="purchase"
        label="Passagem ou pacote"
        :options="$options"
        :value="$purchase"
        :placeholder="$trips->isEmpty() ? 'Nenhuma viagem disponível' : 'Selecione'"
        required
        :autofocus="$client !== null"
        x-ref="purchase"
        @change="purchase = $el.value"
    />

    {{-- O que está na tela vai junto. Se algo mudar no meio da venda, ela não é salva sem avisar. --}}
    <dl x-show="summary" x-cloak aria-live="polite" aria-atomic="true" class="mt-[13px] flex flex-col gap-2 text-sm leading-4 text-muted">
        <x-details.item label="Viagem"><span x-text="summary?.trip"></span></x-details.item>
        <template x-for="(value, label) in summary?.offer" :key="label">
            <div class="break-words">
                <dt class="inline font-medium" x-text="`${label}:`"></dt>
                <dd class="inline">
                    <span x-text="value"></span>
                    <input type="hidden" :name="`seen[${label}]`" :value="seen?.[label] ?? value">
                </dd>
            </div>
        </template>
    </dl>
</div>
