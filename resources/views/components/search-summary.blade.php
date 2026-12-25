@props(['activeFilters', 'total', 'one', 'many', 'clearUrl'])

{{-- Com uma busca ou um filtro ligado, diz quantos registros sobraram e oferece a lista completa. --}}
@if ($activeFilters)
    <p class="px-4 pb-4 text-sm text-muted lg:px-[30px]">
        {{ $total === 1 ? "1 {$one}" : "{$total} {$many}" }}.
        <a href="{{ $clearUrl }}" class="text-primary hover:underline">Limpar busca e filtros</a>
    </p>
@endif
