@props(['label', 'value', 'total' => null, 'color' => null])

{{-- Número em destaque. Com o total, mostra também a parte que ele representa. --}}
<div class="flex min-w-0 flex-col rounded-field bg-white p-4 shadow-panel lg:p-5">
    <dt class="flex items-center gap-2 text-muted">
        @if ($color)
            <span class="size-2.5 shrink-0 rounded-full {{ $color }}" aria-hidden="true"></span>
        @endif
        {{ $label }}
    </dt>
    <dd class="mt-3 flex items-baseline gap-2">
        <span class="text-3xl font-medium">{{ $value }}</span>
        @if ($total)
            <span class="text-muted">{{ round($value / $total * 100) }}%</span>
        @endif
    </dd>
</div>
