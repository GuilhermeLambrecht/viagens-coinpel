@props(['paginator'])

{{-- Aparece só quando há mais de uma página. --}}
@if ($paginator->hasPages())
    <nav aria-label="Paginação" class="flex items-center justify-center gap-4 p-6 text-sm text-muted">
        @if ($paginator->onFirstPage())
            <span class="opacity-50">Anterior</span>
        @else
            <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="text-primary hover:underline">Anterior</a>
        @endif

        <span>Página {{ $paginator->currentPage() }} de {{ $paginator->lastPage() }}</span>

        @if ($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="text-primary hover:underline">Próxima</a>
        @else
            <span class="opacity-50">Próxima</span>
        @endif
    </nav>
@endif
