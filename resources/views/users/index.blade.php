@php
    // As ações voltam para a mesma busca, filtro e página.
    $query = request()->query();
@endphp

<x-layouts.app title="Usuários">
    <x-slot:toolbar>
        <x-toolbar :action="route('users.index')" :add-url="route('users.create', $query)" add-label="Adicionar usuário" search-label="Pesquisar usuário">
            <x-slot:filters>
                <x-select name="status" label="Situação" :options="App\Enums\UserStatus::options()" :value="request('status')" placeholder="Todas" />
            </x-slot:filters>
        </x-toolbar>
    </x-slot:toolbar>

    <h1 class="sr-only">Usuários</h1>

    <x-table>
        <x-slot:head>
            <x-table.heading class="w-[268px]">Usuário</x-table.heading>
            <x-table.heading>E-mail</x-table.heading>
        </x-slot:head>

        @foreach ($users as $user)
            <x-table.row>
                <x-table.cell label="Usuário">
                    {{ $user->name }}
                    @if ($user->isBlocked())
                        <span class="ml-1.5 rounded-field bg-danger/15 px-1.5 py-0.5 text-xs text-ink">Bloqueado</span>
                    @endif
                </x-table.cell>
                <x-table.cell label="E-mail">{{ $user->email }}</x-table.cell>
                <x-table.actions>
                    <x-floating-item :href="route('users.edit', ['user' => $user] + $query)">
                        <x-slot:icon><x-icon.edit class="size-[26px]" /></x-slot:icon>
                        Editar usuário
                    </x-floating-item>

                    @can('block', $user)
                        <form method="POST" action="{{ route($user->isBlocked() ? 'users.unblock' : 'users.block', ['user' => $user] + $query) }}">
                            @csrf
                            @if ($user->isBlocked())
                                @method('DELETE')
                            @endif
                            <x-floating-item type="submit" class="w-full">
                                <x-slot:icon><x-icon.block class="size-[22px]" /></x-slot:icon>
                                {{ $user->isBlocked() ? 'Desbloquear' : 'Bloquear' }} usuário
                            </x-floating-item>
                        </form>
                    @endcan

                    @can('delete', $user)
                        <x-floating-item @click="$dispatch('confirm-delete', {{ Js::from(['url' => route('users.destroy', ['user' => $user] + $query), 'name' => $user->name]) }})">
                            <x-slot:icon><x-icon.trash class="size-6" /></x-slot:icon>
                            Deletar usuário
                        </x-floating-item>
                    @endcan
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

    <x-confirm-delete title="Deletar usuário" />
</x-layouts.app>
