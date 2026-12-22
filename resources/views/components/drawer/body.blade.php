@props(['gap' => 'gap-5'])

<div {{ $attributes->class(['flex min-h-0 flex-1 flex-col overflow-y-auto px-[30px] pt-5 pb-[15px]', $gap]) }}>
    {{ $slot }}
</div>
