@props(['action', 'addUrl', 'addLabel', 'searchLabel', 'filters' => null])

{{-- Barra das listagens: adicionar, filtrar e pesquisar. Busca e filtros vão juntos na mesma consulta. --}}
<form method="GET" action="{{ $action }}" class="flex flex-wrap gap-[15px] lg:flex-nowrap">
    <x-button :href="$addUrl" class="font-medium">+ {{ $addLabel }}</x-button>

    @if ($filters)
        <div class="relative" x-data="{ open: false }" @click.outside="open = false" @keydown.escape.window="open = false">
            <x-button variant="light" class="w-28 font-medium" aria-haspopup="true" ::aria-expanded="open" @click="open = ! open">Filtrar</x-button>

            <div x-show="open" x-cloak class="absolute top-12 right-0 z-20 flex w-64 flex-col gap-5 rounded-field bg-white p-4 shadow-card lg:right-auto lg:left-0">
                {{ $filters }}
                <x-button type="submit">Aplicar</x-button>
            </div>
        </div>
    @endif

    <div class="relative w-full lg:ml-auto lg:w-[336px] lg:min-w-0 lg:shrink">
        <input
            type="search"
            name="search"
            value="{{ request('search') }}"
            placeholder="{{ $searchLabel }}"
            aria-label="{{ $searchLabel }}"
            class="h-[38px] w-full rounded-field pr-11 pl-3.5 shadow-button outline-primary placeholder:text-placeholder"
        >
        <button type="submit" aria-label="Pesquisar" class="absolute inset-y-0 right-3.5 text-icon">
            <x-icon.search class="size-[21px]" />
        </button>
    </div>
</form>
