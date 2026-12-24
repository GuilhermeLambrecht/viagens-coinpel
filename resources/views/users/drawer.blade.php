{{-- A mesma gaveta cadastra e edita. --}}
@php
    // Mantém a busca e a página da lista ao salvar ou fechar.
    $query = request()->query();
    $listUrl = route('users.index', $query);
    $isOwnAccount = $user->is(auth()->user());
@endphp

<x-drawer title="Usuário" :close-url="$listUrl">
    <x-slot:header-action>
        @if ($user->exists && auth()->user()->can('delete', $user))
            <x-drawer.delete :url="route('users.destroy', ['user' => $user] + $query)" :name="$user->name" label="Deletar usuário" />
        @endif
    </x-slot:header-action>

    <form method="POST" action="{{ $user->exists ? route('users.update', ['user' => $user] + $query) : route('users.store') }}" class="flex min-h-0 flex-1 flex-col">
        @csrf
        @if ($user->exists)
            @method('PUT')
        @endif

        <x-drawer.body>
            <x-input name="name" label="Nome completo" :value="$user->name" maxlength="255" autocomplete="off" required autofocus />
            <x-input name="email" label="E-mail" type="email" :value="$user->email" maxlength="255" autocomplete="off" required />
            <x-input
                name="password"
                :label="$isOwnAccount ? 'Nova senha' : 'Senha provisória'"
                type="password"
                minlength="8"
                autocomplete="new-password"
                :placeholder="$user->exists ? 'Em branco, mantém a senha atual' : null"
                :required="! $user->exists"
            />
            @if ($isOwnAccount)
                <x-input name="current_password" label="Senha atual" type="password" autocomplete="current-password" placeholder="Para mudar e-mail ou senha" />
            @endif
        </x-drawer.body>

        <x-drawer.footer>
            <x-button type="submit">{{ $user->exists ? 'Salvar alterações' : 'Finalizar cadastro' }}</x-button>
            <x-button variant="outline" :href="$listUrl">Cancelar</x-button>
        </x-drawer.footer>
    </form>
</x-drawer>
