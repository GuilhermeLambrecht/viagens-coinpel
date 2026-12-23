{{-- A mesma gaveta cadastra e edita. --}}
@php
    // Mantém a busca, os filtros e a página da lista ao salvar ou fechar.
    $query = request()->query();
    $listUrl = route('clients.index', $query);
@endphp

<x-drawer title="Cliente" :close-url="$listUrl">
    <x-slot:header-action>
        @if ($client->exists)
            <x-drawer.delete :url="route('clients.destroy', ['client' => $client] + $query)" :name="$client->name" label="Deletar cliente" />
        @endif
    </x-slot:header-action>

    <form method="POST" action="{{ $client->exists ? route('clients.update', ['client' => $client] + $query) : route('clients.store') }}" class="flex min-h-0 flex-1 flex-col">
        @csrf
        @if ($client->exists)
            @method('PUT')
        @endif

        <x-drawer.body>
            <x-input name="name" label="Nome completo" :value="$client->name" maxlength="255" autocomplete="off" required autofocus />
            <x-input name="cpf" label="CPF" :value="$client->formattedCpf()" x-mask="999.999.999-99" inputmode="numeric" autocomplete="off" required />
            <x-input name="phone" label="Telefone" type="tel" :value="$client->formattedPhone()" x-mask="(99) 999999999" autocomplete="off" required />
            <x-input name="email" label="E-mail (opcional)" type="email" :value="$client->email" maxlength="255" autocomplete="off" />

            <div class="grid grid-cols-2 gap-5">
                <x-input name="city" label="Cidade" :value="$client->city" maxlength="255" autocomplete="off" required />
                <x-select name="state" label="Estado" :options="App\Enums\State::options()" :value="$client->state?->value" compact required />
            </div>
        </x-drawer.body>

        <x-drawer.footer>
            <x-button type="submit">{{ $client->exists ? 'Salvar alterações' : 'Finalizar cadastro' }}</x-button>
            <x-button variant="outline" :href="$listUrl">Cancelar</x-button>
        </x-drawer.footer>
    </form>
</x-drawer>
