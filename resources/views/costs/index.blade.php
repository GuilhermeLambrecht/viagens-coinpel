@php
    // Mantém a busca, os filtros e a página da lista de viagens ao voltar.
    $query = request()->query();
@endphp

<x-layouts.app :title="'Custos e lucro - '.$trip->name">
    <x-slot:toolbar>
        <div class="flex gap-[15px]">
            <x-button variant="light" :href="route('trips.index', $query)" class="w-28">Voltar</x-button>
            <x-button :href="route('trips.costs.create', ['trip' => $trip] + $query)">+ Adicionar custo</x-button>
        </div>
    </x-slot:toolbar>

    <x-page-title>
        <span class="min-w-0 text-center break-words">Custos e lucro: <x-trip-name :$trip /></span>
    </x-page-title>

    <div class="flex flex-col gap-5 p-4 lg:pr-8 lg:pl-[22px]">
        <x-trip-route :$trip />

        <dl class="grid grid-cols-2 gap-4 lg:grid-cols-4 lg:gap-5">
            <x-statistics.balance :$balance />
        </dl>

        <p class="text-center text-sm text-muted">Recebido é o que fica com a agência: os pagamentos e as multas, sem o que volta para os clientes.</p>
    </div>

    <x-table>
        <x-slot:head>
            <x-table.heading class="w-[14%]">Data</x-table.heading>
            <x-table.heading class="w-[16%]">Tipo</x-table.heading>
            <x-table.heading>Descrição</x-table.heading>
            <x-table.heading class="w-[20%]">Cadastrado por</x-table.heading>
            <x-table.heading class="w-[16%]">Valor</x-table.heading>
        </x-slot:head>

        @foreach ($costs as $cost)
            <x-table.row>
                <x-table.cell label="Data">{{ $cost->created_at->format('d/m/Y') }}</x-table.cell>
                <x-table.cell label="Tipo">{{ $cost->type->label() }}</x-table.cell>
                <x-table.cell label="Descrição" :class="$cost->description ? '' : 'max-lg:hidden'"><span class="wrap-anywhere">{{ $cost->description }}</span></x-table.cell>
                <x-table.cell label="Cadastrado por">{{ $cost->creator->name }}</x-table.cell>
                <x-table.cell label="Valor">{{ $cost->formattedAmount() }}</x-table.cell>
                <x-table.actions>
                    <x-row-actions.edit :url="route('trips.costs.edit', ['cost' => $cost] + $query)">Editar custo</x-row-actions.edit>
                    <x-row-actions.delete :url="route('trips.costs.destroy', ['cost' => $cost] + $query)" :name="$cost->summary()">Deletar custo</x-row-actions.delete>
                </x-table.actions>
            </x-table.row>
        @endforeach
    </x-table>

    @if ($costs->isEmpty())
        <p class="p-[30px] text-center text-muted">Nenhum custo nesta viagem.</p>
    @endif

    @if ($drawerCost)
        <x-slot:drawer>
            @include('costs.drawer', ['cost' => $drawerCost])
        </x-slot:drawer>
    @endif

    <x-confirm-delete title="Deletar custo" />
</x-layouts.app>
