@php
    // As ações voltam para a mesma busca, filtro e página.
    $query = request()->query();
@endphp

<x-layouts.app title="Clientes">
    <x-slot:toolbar>
        <x-toolbar :action="route('clients.index')" :$activeFilters :add-url="route('clients.create', $query)" add-label="Adicionar cliente" search-label="Pesquisar cliente">
            <x-slot:filters>
                <x-toolbar.filter name="city" label="Cidade" :options="$cities" placeholder="Todas" />
                <x-toolbar.filter name="state" label="Estado" :options="App\Enums\State::options()" />
            </x-slot:filters>
        </x-toolbar>
    </x-slot:toolbar>

    <h1 class="sr-only">Clientes</h1>

    <x-search-summary :$activeFilters :total="$clients->total()" one="cliente encontrado" many="clientes encontrados" :clear-url="route('clients.index')" />

    <x-table>
        <x-slot:head>
            <x-table.heading class="w-[38%]">Nome</x-table.heading>
            <x-table.heading class="w-[18%]">CPF</x-table.heading>
            <x-table.heading class="w-[18%]">Telefone</x-table.heading>
            <x-table.heading>Cidade</x-table.heading>
        </x-slot:head>

        @foreach ($clients as $client)
            <x-table.row>
                <x-table.cell label="Nome">{{ $client->name }}</x-table.cell>
                <x-table.cell label="CPF">{{ $client->formattedCpf() }}</x-table.cell>
                <x-table.cell label="Telefone">{{ $client->formattedPhone() }}</x-table.cell>
                <x-table.cell label="Cidade">{{ $client->city }}/{{ $client->state->value }}</x-table.cell>
                <x-table.actions>
                    <x-row-actions.edit :url="route('clients.edit', ['client' => $client] + $query)">Editar cliente</x-row-actions.edit>
                    <x-row-actions.sell :url="route('contracts.create-for-client', $client)" />
                    <x-row-actions.delete :url="route('clients.destroy', ['client' => $client] + $query)" :name="$client->name">Deletar cliente</x-row-actions.delete>
                </x-table.actions>
            </x-table.row>
        @endforeach
    </x-table>

    @if ($clients->isEmpty())
        <p class="p-[30px] text-center text-muted">Nenhum cliente encontrado.</p>
    @endif

    <x-pagination :paginator="$clients" />

    @if ($drawerClient)
        <x-slot:drawer>
            @include('clients.drawer', ['client' => $drawerClient])
        </x-slot:drawer>
    @endif

    <x-confirm-delete title="Deletar cliente" />
</x-layouts.app>
