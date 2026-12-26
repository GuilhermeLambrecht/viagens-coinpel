@php
    // As ações voltam para a mesma busca, filtro e página.
    $query = request()->query();
@endphp

<x-layouts.app title="Viagens">
    <x-slot:toolbar>
        <x-toolbar :action="route('trips.index')" :$activeFilters :add-url="route('trips.create', $query)" add-label="Adicionar viagem" search-label="Pesquisar viagem">
            <x-slot:filters>
                <x-toolbar.filter name="status" label="Status" :options="App\Enums\TripStatus::options()" />
                <x-toolbar.filter name="rule" label="Regra" :options="App\Enums\TripRule::options()" placeholder="Todas" />
                <x-toolbar.period label="Saída de" />
            </x-slot:filters>
        </x-toolbar>
    </x-slot:toolbar>

    <h1 class="sr-only">Viagens</h1>

    <x-search-summary :$activeFilters :total="$trips->total()" one="viagem encontrada" many="viagens encontradas" :clear-url="route('trips.index')" />

    <x-table>
        <x-slot:head>
            <x-table.heading class="w-[158px]">Status</x-table.heading>
            <x-table.heading class="w-[140px]">Nome</x-table.heading>
            <x-table.heading class="w-[136px]">Data</x-table.heading>
            <x-table.heading class="w-[103px]">Horário</x-table.heading>
            <x-table.heading class="w-[225px]">Rota</x-table.heading>
            <x-table.heading class="w-[140px]">Veículo</x-table.heading>
            <x-table.heading class="w-[124px]">Regra</x-table.heading>
            <x-table.heading>Motorista</x-table.heading>
        </x-slot:head>

        @foreach ($trips as $trip)
            <x-table.row>
                <x-table.cell label="Status">{{ $trip->status->label() }}</x-table.cell>
                <x-table.cell label="Nome">{{ $trip->name }}</x-table.cell>
                <x-table.cell label="Data">{{ $trip->departure_at->format('d/m/Y') }}</x-table.cell>
                <x-table.cell label="Horário">{{ $trip->departure_at->format('H:i') }}</x-table.cell>
                <x-table.cell label="Rota">
                    <span class="flex items-center gap-2" title="{{ $trip->origin }} para {{ $trip->destination }}">
                        <span class="min-w-0 truncate lg:max-w-[70px] xl:max-w-[88px]">{{ $trip->origin }}</span>
                        <x-icon.chevron-right class="h-[13px] w-2 shrink-0 text-strong" />
                        <span class="min-w-0 truncate lg:max-w-[70px] xl:max-w-[95px]">{{ $trip->destination }}</span>
                    </span>
                </x-table.cell>
                <x-table.cell label="Veículo">{{ $trip->vehicle->prefix }} - {{ $trip->vehicle->type->shortLabel() }}</x-table.cell>
                <x-table.cell label="Regra">{{ $trip->rule->label() }}</x-table.cell>
                <x-table.cell label="Motorista"><span title="{{ $trip->driver->name }}">{{ Str::before($trip->driver->name, ' ') }}</span></x-table.cell>
                <x-table.actions>
                    <x-row-actions.edit :url="route('trips.edit', ['trip' => $trip] + $query)">Editar viagem</x-row-actions.edit>
                    <x-floating-item :href="route('trips.passengers', ['trip' => $trip] + $query)">
                        <x-slot:icon><x-icon.users class="size-6" /></x-slot:icon>
                        Ver passageiros
                    </x-floating-item>
                    <x-floating-item :href="route('trips.costs.index', ['trip' => $trip] + $query)">
                        <x-slot:icon><x-icon.chart class="size-6" /></x-slot:icon>
                        Custos e lucro
                    </x-floating-item>
                    @if ($trip->isForSale())
                        <x-row-actions.sell :url="route('contracts.create-for-trip', $trip)" />
                    @endif
                    <x-floating-item :href="route('trips.duplicate', ['trip' => $trip] + $query)">
                        <x-slot:icon><x-icon.duplicate class="size-[26px]" /></x-slot:icon>
                        Duplicar viagem
                    </x-floating-item>
                    <x-floating-item :href="route('trips.return', ['trip' => $trip] + $query)">
                        <x-slot:icon><x-icon.round-trip class="size-[26px]" /></x-slot:icon>
                        Criar volta
                    </x-floating-item>
                    <x-row-actions.delete :url="route('trips.destroy', ['trip' => $trip] + $query)" :name="$trip->description()">Deletar viagem</x-row-actions.delete>
                </x-table.actions>
            </x-table.row>
        @endforeach
    </x-table>

    @if ($trips->isEmpty())
        <p class="p-[30px] text-center text-muted">Nenhuma viagem encontrada.</p>
    @endif

    <x-pagination :paginator="$trips" />

    <x-confirm-delete title="Deletar viagem" />
</x-layouts.app>
