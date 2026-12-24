@php
    // As ações voltam para a mesma busca, filtro e página.
    $query = request()->query();
@endphp

<x-layouts.app title="Veículos">
    <x-slot:toolbar>
        <x-toolbar :action="route('vehicles.index')" :$activeFilters :add-url="route('vehicles.create', $query)" add-label="Adicionar veículo" search-label="Pesquisar veículo">
            <x-slot:filters>
                <x-toolbar.filter name="type" label="Tipo de veículo" :options="App\Enums\VehicleType::options()" />
                <x-toolbar.filter name="seat_type" label="Bancada" :options="App\Enums\SeatType::options()" placeholder="Todas" />
            </x-slot:filters>
        </x-toolbar>
    </x-slot:toolbar>

    <h1 class="sr-only">Veículos</h1>

    <x-search-summary :$activeFilters :total="$vehicles->total()" one="veículo encontrado" many="veículos encontrados" :clear-url="route('vehicles.index')" />

    <x-table>
        <x-slot:head>
            <x-table.heading class="w-[158px]">Prefixo</x-table.heading>
            <x-table.heading class="w-[155px]">Placa</x-table.heading>
            <x-table.heading class="w-[175px]">Modelo</x-table.heading>
            <x-table.heading class="w-[146px]">Chassi</x-table.heading>
            <x-table.heading class="w-[180px]">Tipo de veículo</x-table.heading>
            <x-table.heading class="w-[154px]">Capacidade</x-table.heading>
            <x-table.heading>Ano</x-table.heading>
        </x-slot:head>

        @foreach ($vehicles as $vehicle)
            <x-table.row>
                <x-table.cell label="Prefixo">{{ $vehicle->prefix }}</x-table.cell>
                <x-table.cell label="Placa">{{ $vehicle->formattedPlate() }}</x-table.cell>
                <x-table.cell label="Modelo">{{ $vehicle->model }}</x-table.cell>
                <x-table.cell label="Chassi">{{ $vehicle->chassis }}</x-table.cell>
                <x-table.cell label="Tipo de veículo">{{ $vehicle->type->shortLabel() }}</x-table.cell>
                <x-table.cell label="Capacidade">{{ $vehicle->capacity }}</x-table.cell>
                <x-table.cell label="Ano">{{ $vehicle->year }}</x-table.cell>
                <x-table.actions>
                    <x-row-actions.edit :url="route('vehicles.edit', ['vehicle' => $vehicle] + $query)">Editar veículo</x-row-actions.edit>
                    <x-row-actions.delete :url="route('vehicles.destroy', ['vehicle' => $vehicle] + $query)" :name="$vehicle->description()">Deletar veículo</x-row-actions.delete>
                </x-table.actions>
            </x-table.row>
        @endforeach
    </x-table>

    @if ($vehicles->isEmpty())
        <p class="p-[30px] text-center text-muted">Nenhum veículo encontrado.</p>
    @endif

    <x-pagination :paginator="$vehicles" />

    @if ($drawerVehicle)
        <x-slot:drawer>
            @include('vehicles.drawer', ['vehicle' => $drawerVehicle])
        </x-slot:drawer>
    @endif

    <x-confirm-delete title="Deletar veículo" />
</x-layouts.app>
