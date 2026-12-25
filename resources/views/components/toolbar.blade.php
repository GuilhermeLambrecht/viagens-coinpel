@props(['action', 'searchLabel', 'addUrl' => null, 'addLabel' => null, 'filters' => null, 'activeFilters' => []])

{{-- Barra das listagens: adicionar, filtrar e pesquisar. Busca e filtros vão juntos na mesma consulta. --}}
<form method="GET" action="{{ $action }}" class="flex flex-wrap gap-[15px] lg:flex-nowrap">
    @if ($addUrl)
        <x-button :href="$addUrl" class="font-medium">+ {{ $addLabel }}</x-button>
    @endif

    @if ($filters)
        {{--
            Encolhe em telas muito estreitas, para o botão e o painel não saírem da tela.
            Com uma data errada no painel fechado, o navegador seguraria a busca sem dizer nada. O painel abre e mostra o motivo.
        --}}
        <x-dropdown
            class="relative max-w-28 grow"
            @invalid.capture="open || $nextTick(() => requestAnimationFrame(() => $event.target.reportValidity())); open = true"
        >
            <x-slot:trigger>
                <x-button variant="light" class="w-full font-medium" x-bind="toggle">
                    Filtrar
                    @if (Arr::except($activeFilters, 'search'))
                        <span class="absolute top-1.5 right-1.5 size-2.5 rounded-full bg-danger"></span>
                        <span class="sr-only">(filtro ligado)</span>
                    @endif
                </x-button>
            </x-slot:trigger>

            <x-slot:panel @class([
                'absolute top-12 z-20 flex w-64 flex-col gap-5 rounded-field bg-white p-4 shadow-card',
                'right-0 lg:right-auto lg:left-0' => $addUrl,
                'left-0' => ! $addUrl,
            ])>
                {{ $filters }}
                <x-button type="submit">Aplicar</x-button>
            </x-slot:panel>
        </x-dropdown>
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
