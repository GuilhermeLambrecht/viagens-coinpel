@php
    // As ações voltam para a mesma busca, filtro e página.
    $query = request()->query();
@endphp

<x-layouts.app title="Pacotes">
    <x-slot:toolbar>
        <x-toolbar :action="route('packages.index')" :$activeFilters :add-url="route('packages.create', $query)" add-label="Adicionar pacote" search-label="Pesquisar pacote">
            <x-slot:filters>
                <x-toolbar.filter name="item" label="Inclui" :options="App\Enums\PackageItem::options()" />
                <x-toolbar.filter name="status" label="Status da viagem" :options="App\Enums\TripStatus::options()" />
            </x-slot:filters>
        </x-toolbar>
    </x-slot:toolbar>

    <h1 class="sr-only">Pacotes</h1>

    <x-search-summary :$activeFilters :total="$packages->total()" one="pacote encontrado" many="pacotes encontrados" :clear-url="route('packages.index')" />

    <x-table>
        <x-slot:head>
            <x-table.heading class="w-[22%]">Pacote</x-table.heading>
            <x-table.heading class="w-[20%]">Viagem</x-table.heading>
            <x-table.heading class="w-[12%]">Saída</x-table.heading>
            <x-table.heading>Inclui</x-table.heading>
            <x-table.heading class="w-[13%]">Valor</x-table.heading>
        </x-slot:head>

        @foreach ($packages as $package)
            <x-table.row>
                <x-table.cell label="Pacote">{{ $package->name }}</x-table.cell>
                <x-table.cell label="Viagem"><x-trip-name :trip="$package->trip" /></x-table.cell>
                <x-table.cell label="Saída">{{ $package->trip->departure_at->format('d/m/Y') }}</x-table.cell>
                <x-table.cell label="Inclui">{{ $package->items->map->label()->join(', ') }}</x-table.cell>
                <x-table.cell label="Valor">{{ $package->formattedPrice() }}</x-table.cell>
                <x-table.actions>
                    <x-row-actions.edit :url="route('packages.edit', ['package' => $package] + $query)">Editar pacote</x-row-actions.edit>
                    <x-row-actions.delete :url="route('packages.destroy', ['package' => $package] + $query)" :name="$package->name">Deletar pacote</x-row-actions.delete>
                </x-table.actions>
            </x-table.row>
        @endforeach
    </x-table>

    @if ($packages->isEmpty())
        <p class="p-[30px] text-center text-muted">Nenhum pacote encontrado.</p>
    @endif

    <x-pagination :paginator="$packages" />

    @if ($drawerPackage)
        <x-slot:drawer>
            @include('packages.drawer', ['package' => $drawerPackage])
        </x-slot:drawer>
    @endif

    <x-confirm-delete title="Deletar pacote" />
</x-layouts.app>
