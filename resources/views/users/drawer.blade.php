@php
    // Mantém a busca e a página da lista ao fechar.
    $query = request()->query();
@endphp

<x-drawer title="Usuário" :close-url="route('users.index', $query)">
    <form method="POST" action="{{ route('users.store') }}" class="flex min-h-0 flex-1 flex-col">
        @csrf

        <x-drawer.body>
            <x-input name="name" label="Nome completo" maxlength="255" autocomplete="off" required autofocus />
            <x-input name="email" label="E-mail" type="email" maxlength="255" autocomplete="off" required />
            <x-input name="password" label="Senha provisória" type="password" minlength="8" autocomplete="new-password" required />
        </x-drawer.body>

        <x-drawer.footer>
            <x-button type="submit">Finalizar cadastro</x-button>
            <x-button variant="outline" :href="route('users.index', $query)">Cancelar</x-button>
        </x-drawer.footer>
    </form>
</x-drawer>
