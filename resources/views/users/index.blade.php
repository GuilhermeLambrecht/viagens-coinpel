<x-layouts.app title="Usuários">
    <x-slot:toolbar>
        <x-toolbar :action="route('users.index')" :add-url="route('users.create', request()->query())" add-label="Adicionar usuário" search-label="Pesquisar usuário" />
    </x-slot:toolbar>

    <h1 class="sr-only">Usuários</h1>

    <x-table>
        <x-slot:head>
            <x-table.heading class="w-[268px]">Usuário</x-table.heading>
            <x-table.heading>E-mail</x-table.heading>
        </x-slot:head>

        @foreach ($users as $user)
            <x-table.row>
                <x-table.cell label="Usuário">{{ $user->name }}</x-table.cell>
                <x-table.cell label="E-mail">{{ $user->email }}</x-table.cell>
                <x-table.actions>
                    <x-floating-item :href="route('users.edit', ['user' => $user] + request()->query())">
                        <x-slot:icon><x-icon.edit class="size-[26px]" /></x-slot:icon>
                        Editar usuário
                    </x-floating-item>
                </x-table.actions>
            </x-table.row>
        @endforeach
    </x-table>

    @if ($users->isEmpty())
        <p class="p-[30px] text-center text-muted">Nenhum usuário encontrado.</p>
    @endif

    <x-pagination :paginator="$users" />

    @if ($drawerUser)
        @include('users.drawer', ['user' => $drawerUser])
    @endif
</x-layouts.app>
