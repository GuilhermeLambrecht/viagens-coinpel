@php
    // Mantém a busca, os filtros e a página da lista de viagens ao voltar.
    $query = request()->query();

    // Editar um passageiro abre outra tela, que depois volta para esta.
    $origin = ['passengers_of' => ['trip' => $trip->id] + $query];
@endphp

<x-layouts.app :title="'Passageiros - '.$trip->name">
    <x-slot:toolbar>
        <div class="flex gap-[15px]">
            <x-button variant="light" :href="route('trips.index', $query)" class="w-28">Voltar</x-button>
            @if ($contracts->isNotEmpty() && ! $isCanceled)
                <x-button :href="route('trips.boarding-list', ['trip' => $trip] + $query)">Lista de embarque</x-button>
            @endif
        </div>
    </x-slot:toolbar>

    <x-page-title>
        <span class="min-w-0 text-center break-words">Passageiros: <x-trip-name :$trip /></span>
    </x-page-title>

    <div class="flex flex-col gap-5 p-4 lg:pr-8 lg:pl-[22px]">
        <p class="text-center text-muted">
            {{ $trip->origin }} para {{ $trip->destination }}, saída em {{ $trip->departure_at->format('d/m/Y') }} às {{ $trip->departure_at->format('H:i') }}, veículo {{ $trip->vehicle->prefix }}
        </p>

        <dl class="grid grid-cols-2 gap-4 lg:grid-cols-4 lg:gap-5">
            @if ($isCanceled)
                @foreach ($trip->settlement($contracts) as $label => $value)
                    <x-statistics.card :$label :$value long />
                @endforeach
            @else
                <x-statistics.card label="Lugares vendidos" :value="$contracts->count()" />
                <x-statistics.card label="Lugares livres" :value="$trip->seatsLeft()" />
                <x-statistics.card label="Já pago" :value="$trip->formattedReceived()" long />
                <x-statistics.card label="Falta receber" :value="$trip->formattedToReceive()" long />
            @endif
        </dl>
    </div>

    <x-table>
        <x-slot:head>
            <x-table.heading class="w-[22%]">Nome</x-table.heading>
            <x-table.heading class="w-[15%]">CPF</x-table.heading>
            <x-table.heading class="w-[15%]">Telefone</x-table.heading>
            <x-table.heading class="w-[13%]">Nascimento</x-table.heading>
            <x-table.heading>Comprou</x-table.heading>
            <x-table.heading class="w-[11%]">Situação</x-table.heading>
        </x-slot:head>

        @foreach ($contracts as $contract)
            <x-table.row>
                <x-table.cell label="Nome">
                    {{ $contract->client->name }}
                    @if ($contract->client->isMinorOn($trip->departure_at))
                        <x-tag>Menor de idade</x-tag>
                    @endif
                </x-table.cell>
                <x-table.cell label="CPF" class="whitespace-nowrap">{{ $contract->client->formattedCpf() }}</x-table.cell>
                <x-table.cell label="Telefone" class="whitespace-nowrap">{{ $contract->client->formattedPhone() }}</x-table.cell>
                <x-table.cell label="Nascimento">{{ $contract->client->formattedBirthDate() }}</x-table.cell>
                <x-table.cell label="Comprou">{{ $contract->purchaseName() }}</x-table.cell>
                <x-table.cell label="Situação"><x-contract-status :$contract /></x-table.cell>
                <x-table.actions>
                    <x-row-actions.receive :$contract />
                    <x-row-actions.refund :$contract />
                    <x-row-actions.edit :url="route('contracts.edit', ['contract' => $contract] + $origin)">Editar contrato</x-row-actions.edit>
                    <x-row-actions.edit :url="route('clients.edit', ['client' => $contract->client] + $origin)">Editar cliente</x-row-actions.edit>
                </x-table.actions>
            </x-table.row>
        @endforeach
    </x-table>

    @if ($contracts->isEmpty())
        <p class="p-[30px] text-center text-muted">Nenhum passageiro nesta viagem.</p>
    @endif

    @include('payments.receive')
    @include('refunds.give')
</x-layouts.app>
