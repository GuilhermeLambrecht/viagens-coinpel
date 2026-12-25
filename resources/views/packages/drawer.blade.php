@php
    $isSold = $package->contracts()->exists();

    // Quando o formulário volta com os dados, vale o que foi marcado no formulário, mesmo que nada tenha sido marcado.
    $items = session()->hasOldInput() && ! $isSold ? (array) old('items', []) : $package->items->map->value->all();
@endphp

<x-drawer.form title="Pacote" module="packages" :record="$package" :name="$package->name">
    @if ($isSold)
        <p class="text-sm leading-4 text-muted">Este pacote já tem contratos, então só o nome e o valor podem mudar.</p>
    @endif

    <x-input name="name" label="Nome do pacote" :value="$package->name" maxlength="255" autocomplete="off" required autofocus />
    <x-select
        name="trip_id"
        label="Viagem"
        :options="$trips->mapWithKeys(fn ($trip) => [$trip->id => $trip->fullName().($trip->status === App\Enums\TripStatus::Canceled ? ' (cancelada)' : '')])"
        :value="$package->trip_id"
        :placeholder="$trips->isEmpty() ? 'Nenhuma viagem disponível' : 'Selecione'"
        :disabled="$isSold"
        required
    />
    <x-price-input name="price" label="Valor por pessoa" :value="$package->formattedPrice()" required />

    <fieldset @disabled($isSold)>
        <legend class="mb-[13px] text-sm leading-4 text-muted">O que está incluso:</legend>
        {{-- Fica antes dos botões para aparecer junto do primeiro, que recebe o foco. --}}
        @error('items')
            <p id="items-error" class="mb-[13px] text-sm leading-4 text-error">{{ $message }}</p>
        @enderror
        <div class="grid grid-cols-2 gap-x-5 gap-y-[15px]">
            @foreach (App\Enums\PackageItem::cases() as $item)
                <x-toggle name="items[]" :value="$item->value" :icon="$item->icon()" :checked="in_array($item->value, $items, true)">{{ $item->label() }}</x-toggle>
            @endforeach
        </div>
    </fieldset>
</x-drawer.form>
