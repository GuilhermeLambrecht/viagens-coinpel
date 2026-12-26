@props(['label', 'value', 'percentage' => null, 'color' => null, 'long' => false, 'alert' => false])

{{-- Número em destaque, que pode mostrar também a parte que ele representa. O longo, como um valor em reais, fica menor em telas pequenas, e o alert fica vermelho. --}}
<div class="flex min-w-0 flex-col rounded-field bg-white p-4 shadow-panel lg:p-5">
    <dt class="flex items-center gap-2 text-muted">
        @if ($color)
            <span class="size-2.5 shrink-0 rounded-full {{ $color }}" aria-hidden="true"></span>
        @endif
        {{ $label }}
    </dt>
    <dd class="mt-3 flex items-baseline gap-2">
        <span @class(['font-medium', 'text-3xl' => ! $long, 'text-xl xl:text-3xl' => $long, 'text-error' => $alert])>{{ $value }}</span>
        @if ($percentage !== null)
            <span class="text-muted">{{ $percentage }}%</span>
        @endif
    </dd>
</div>
