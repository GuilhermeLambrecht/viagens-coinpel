@props(['icon', 'href' => null])

{{-- Item dos menus flutuantes: vira link quando recebe href, e botão quando não recebe. --}}
@php
    $classes = 'flex h-[35px] items-center gap-[5px] rounded-field bg-white pr-3.5 pl-2.5 text-sm text-muted shadow-card hover:text-ink';
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->class($classes) }}>
        <span class="flex w-[27px] justify-center text-ink">{{ $icon }}</span>
        {{ $slot }}
    </a>
@else
    <button {{ $attributes->merge(['type' => 'button'])->class($classes) }}>
        <span class="flex w-[27px] justify-center text-ink">{{ $icon }}</span>
        {{ $slot }}
    </button>
@endif
