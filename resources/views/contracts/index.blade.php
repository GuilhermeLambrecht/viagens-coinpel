@php
    // As ações voltam para a mesma busca, filtro e página.
    $query = request()->query();
@endphp

<x-layouts.app title="Contratos">
    <x-slot:toolbar>
        <x-toolbar :action="route('contracts.index')" :$activeFilters :add-url="route('contracts.create', $query)" add-label="Adicionar contrato" search-label="Pesquisar contrato">
            <x-slot:filters>
                <x-toolbar.filter name="status" label="Situação" placeholder="Todas" :options="App\Enums\ContractStatus::filterOptions()" />
                <x-toolbar.filter name="trip_status" label="Status da viagem" :options="App\Enums\TripStatus::options()" />
                <x-toolbar.filter name="seller" label="Vendido por" :options="$sellers" />
            </x-slot:filters>
        </x-toolbar>
    </x-slot:toolbar>

    <h1 class="sr-only">Contratos</h1>

    <x-search-summary :$activeFilters :total="$contracts->total()" one="contrato encontrado" many="contratos encontrados" :clear-url="route('contracts.index')" />

    <x-table>
        <x-slot:head>
            <x-table.heading class="w-[21%]">Cliente</x-table.heading>
            <x-table.heading class="w-[17%]">Viagem</x-table.heading>
            <x-table.heading class="w-[12%]">Saída</x-table.heading>
            <x-table.heading>Comprou</x-table.heading>
            <x-table.heading class="w-[13%]">Valor</x-table.heading>
            <x-table.heading class="w-[12%]">Situação</x-table.heading>
        </x-slot:head>

        @foreach ($contracts as $contract)
            <x-table.row>
                <x-table.cell label="Cliente">{{ $contract->client->name }}</x-table.cell>
                <x-table.cell label="Viagem"><x-trip-name :trip="$contract->trip" /></x-table.cell>
                <x-table.cell label="Saída">{{ $contract->trip->departure_at->format('d/m/Y') }}</x-table.cell>
                <x-table.cell label="Comprou">{{ $contract->purchaseName() }}</x-table.cell>
                <x-table.cell label="Valor">
                    {{ $contract->formattedPrice() }}
                    @if ($contract->isToRefund())
                        <span class="block text-xs">Devolver <span class="whitespace-nowrap">{{ $contract->formattedRefund() }}</span></span>
                    @endif
                </x-table.cell>
                <x-table.cell label="Situação"><x-contract-status :$contract /></x-table.cell>
                <x-table.actions>
                    <x-row-actions.receive :$contract />
                    <x-row-actions.refund :$contract />
                    <x-row-actions.statement :url="route('contracts.statement', ['contract' => $contract] + $query)" />
                    <x-row-actions.edit :url="route('contracts.edit', ['contract' => $contract] + $query)">Editar contrato</x-row-actions.edit>
                    <x-row-actions.delete :url="route('contracts.destroy', ['contract' => $contract] + $query)" :name="$contract->description()">Deletar contrato</x-row-actions.delete>
                </x-table.actions>
            </x-table.row>
        @endforeach
    </x-table>

    @if ($contracts->isEmpty())
        <p class="p-[30px] text-center text-muted">Nenhum contrato encontrado.</p>
    @endif

    <x-pagination :paginator="$contracts" />

    @if ($drawerContract)
        <x-slot:drawer>
            @include('contracts.drawer', ['contract' => $drawerContract])
        </x-slot:drawer>
    @endif

    <x-confirm-delete title="Deletar contrato" />
    @include('payments.receive')
    @include('refunds.give')
    @if ($drawerContract?->exists)
        @include('payments.correct')
        @include('refunds.correct', ['contract' => $drawerContract])
    @endif
</x-layouts.app>
