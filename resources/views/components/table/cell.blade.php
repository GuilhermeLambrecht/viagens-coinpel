@props(['label'])

<td {{ $attributes->class('flex gap-2 py-1 pr-10 text-muted lg:table-cell lg:py-0 lg:pr-0 lg:pl-3.5 lg:first:pl-[30px] xl:pl-[30px]') }}>
    <span class="shrink-0 text-ink lg:hidden">{{ $label }}:</span>
    <span class="min-w-0 break-words">{{ $slot }}</span>
</td>
