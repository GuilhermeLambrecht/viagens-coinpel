{{-- A mesma gaveta cadastra e edita. --}}
@php
    // Mantém a busca, os filtros e a página da lista ao salvar ou fechar.
    $query = request()->query();
    $listUrl = route('vehicles.index', $query);

    // Depois de um erro, vale o que foi marcado no formulário, mesmo que nada tenha sido marcado.
    $amenities = $errors->any() ? (array) old('amenities', []) : $vehicle->amenities->map->value->all();
@endphp

<x-drawer title="Veículo" :close-url="$listUrl">
    <x-slot:header-action>
        @if ($vehicle->exists)
            <x-drawer.delete :url="route('vehicles.destroy', ['vehicle' => $vehicle] + $query)" :name="$vehicle->name" label="Deletar veículo" />
        @endif
    </x-slot:header-action>

    <form method="POST" action="{{ $vehicle->exists ? route('vehicles.update', ['vehicle' => $vehicle] + $query) : route('vehicles.store') }}" class="flex min-h-0 flex-1 flex-col">
        @csrf
        @if ($vehicle->exists)
            @method('PUT')
        @endif

        <x-drawer.body>
            <x-input name="prefix" label="Prefixo" :value="$vehicle->prefix" inputmode="numeric" maxlength="6" autocomplete="off" required autofocus />
            <x-input name="name" label="Nome de identificação" :value="$vehicle->name" maxlength="255" autocomplete="off" required />
            <x-input name="plate" label="Placa" :value="$vehicle->formattedPlate()" class="uppercase" maxlength="8" autocomplete="off" required />
            <x-input name="model" label="Modelo" :value="$vehicle->model" maxlength="255" required />
            <x-input name="chassis" label="Chassi" :value="$vehicle->chassis" maxlength="255" required />
            <x-input name="capacity" label="Capacidade" :value="$vehicle->capacity" inputmode="numeric" maxlength="3" autocomplete="off" required />
            <x-select name="type" label="Tipo de ônibus" :options="App\Enums\VehicleType::options()" :value="$vehicle->type?->value" required />
            <x-select name="seat_type" label="Bancada" :options="App\Enums\SeatType::options()" :value="$vehicle->seat_type?->value" required />
            <x-input name="year" label="Ano" :value="$vehicle->year" inputmode="numeric" maxlength="4" autocomplete="off" required />

            <fieldset class="mt-2.5">
                <legend class="sr-only">Comodidades</legend>
                <div class="grid grid-cols-2 gap-x-5 gap-y-[15px]">
                    @foreach (App\Enums\Amenity::cases() as $amenity)
                        <x-toggle
                            name="amenities[]"
                            :value="$amenity->value"
                            :icon="$amenity->icon()"
                            :checked="in_array($amenity->value, $amenities, true)"
                            class="last:odd:col-span-2 last:odd:justify-self-center"
                        >{{ $amenity->label() }}</x-toggle>
                    @endforeach
                </div>
            </fieldset>
        </x-drawer.body>

        <x-drawer.footer>
            <x-button type="submit">{{ $vehicle->exists ? 'Salvar alterações' : 'Finalizar cadastro' }}</x-button>
            <x-button variant="outline" :href="$listUrl">Cancelar</x-button>
        </x-drawer.footer>
    </form>
</x-drawer>
