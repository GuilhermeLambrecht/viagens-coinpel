{{-- A mesma gaveta cadastra e edita. --}}
@php
    // Mantém a busca, os filtros e a página da lista ao salvar ou fechar.
    $query = request()->query();
    $listUrl = route('packages.index', $query);

    $isSold = $package->contracts()->exists();

    // Depois de um erro, vale o que foi marcado no formulário, mesmo que nada tenha sido marcado.
    $items = $errors->any() && ! $isSold ? (array) old('items', []) : $package->items->map->value->all();
@endphp

<x-drawer title="Pacote" :close-url="$listUrl">
    <x-slot:header-action>
        @if ($package->exists)
            <x-drawer.delete :url="route('packages.destroy', ['package' => $package] + $query)" :name="$package->name" label="Deletar pacote" />
        @endif
    </x-slot:header-action>

    <form method="POST" action="{{ $package->exists ? route('packages.update', ['package' => $package] + $query) : route('packages.store') }}" class="flex min-h-0 flex-1 flex-col">
        @csrf
        @if ($package->exists)
            @method('PUT')
        @endif

        <x-drawer.body>
            @if ($isSold)
                <p class="text-sm leading-4 text-muted">Este pacote já tem contratos, então só o nome e o valor podem mudar.</p>
            @endif

            <x-input name="name" label="Nome do pacote" :value="$package->name" maxlength="255" autocomplete="off" required autofocus />
            <x-select
                name="trip_id"
                label="Viagem"
                :options="$trips->mapWithKeys(fn ($trip) => [$trip->id => $trip->nameWithDate()])"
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
                    <p id="items-error" class="mb-[13px] text-sm leading-4 text-danger">{{ $message }}</p>
                @enderror
                <div class="grid grid-cols-2 gap-x-5 gap-y-[15px]">
                    @foreach (App\Enums\PackageItem::cases() as $item)
                        <x-toggle name="items[]" :value="$item->value" :icon="$item->icon()" :checked="in_array($item->value, $items, true)">{{ $item->label() }}</x-toggle>
                    @endforeach
                </div>
            </fieldset>
        </x-drawer.body>

        <x-drawer.footer>
            <x-button type="submit">{{ $package->exists ? 'Salvar alterações' : 'Finalizar cadastro' }}</x-button>
            <x-button variant="outline" :href="$listUrl">Cancelar</x-button>
        </x-drawer.footer>
    </form>
</x-drawer>
