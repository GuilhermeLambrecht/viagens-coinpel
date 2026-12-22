@props(['route', 'label'])

@php
    $active = request()->routeIs("{$route}.*");
@endphp

<a
    href="{{ route("{$route}.index") }}"
    @if ($active) aria-current="page" @endif
    @class([
        'flex h-11 items-center gap-3.5 pl-[17px] font-menu text-menu-text hover:bg-menu-active',
        'bg-menu-active' => $active,
    ])
>
    <span class="flex w-8 shrink-0 justify-center">{{ $slot }}</span>
    {{ $label }}
</a>
