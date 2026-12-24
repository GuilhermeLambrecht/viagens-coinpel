@php
    // As ações voltam para a mesma busca, filtro e página.
    $query = request()->query();
@endphp

<x-layouts.app title="Motoristas">
    <x-slot:toolbar>
        <x-toolbar :action="route('drivers.index')" :$activeFilters :add-url="route('drivers.create', $query)" add-label="Adicionar motorista" search-label="Pesquisar motorista">
            <x-slot:filters>
                <x-toolbar.filter name="city" label="Cidade" :options="$cities" placeholder="Todas" />
                <x-toolbar.filter name="state" label="Estado" :options="App\Enums\State::options()" />
            </x-slot:filters>
        </x-toolbar>
    </x-slot:toolbar>

    <h1 class="sr-only">Motoristas</h1>

    <x-search-summary :$activeFilters :total="$drivers->total()" one="motorista encontrado" many="motoristas encontrados" :clear-url="route('drivers.index')" />

    <ul class="grid grid-cols-1 gap-5 p-4 lg:grid-cols-2 lg:pt-[19px] lg:pr-8 lg:pl-[22px]">
        @foreach ($drivers as $driver)
            <li class="relative flex min-h-[118px] items-center gap-[25px] rounded-field bg-white pl-5 shadow-panel xl:pl-[47px]">
                <x-avatar :name="$driver->name" :src="$driver->photoUrl()" text-size="text-3xl" class="size-[77px] shrink-0" />

                <div class="min-w-0 flex-1 pr-14 leading-[19px]">
                    {{-- O link cobre o cartão inteiro. --}}
                    <a href="{{ route('drivers.show', ['driver' => $driver] + $query) }}" class="block truncate font-bold after:absolute after:inset-0 after:rounded-field">{{ $driver->name }}</a>
                    <p class="mt-1.5 truncate text-muted">{{ $driver->email }}</p>
                </div>

                <div class="absolute top-[19px] right-[21px]">
                    <x-row-actions>
                        <x-row-actions.edit :url="route('drivers.edit', ['driver' => $driver] + $query)">Editar motorista</x-row-actions.edit>
                        <x-row-actions.delete :url="route('drivers.destroy', ['driver' => $driver] + $query)" :name="$driver->name">Deletar motorista</x-row-actions.delete>
                    </x-row-actions>
                </div>
            </li>
        @endforeach
    </ul>

    @if ($drivers->isEmpty())
        <p class="p-[30px] text-center text-muted">Nenhum motorista encontrado.</p>
    @endif

    <x-pagination :paginator="$drivers" />

    @if ($drawerDriver)
        <x-slot:drawer>
            @include($drawerView, ['driver' => $drawerDriver])
        </x-slot:drawer>
    @endif

    <x-confirm-delete title="Deletar motorista" />
</x-layouts.app>
