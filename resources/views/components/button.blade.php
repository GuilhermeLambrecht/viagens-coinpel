@props(['variant' => 'primary', 'href' => null])

{{-- Vira link quando recebe href, e botão quando não recebe. --}}
@php
    $classes = 'inline-flex h-[38px] items-center justify-center rounded-field px-2.5 whitespace-nowrap disabled:cursor-wait disabled:opacity-70 '.match ($variant) {
        'primary' => 'bg-primary text-white hover:bg-primary/90',
        'light' => 'bg-white text-strong shadow-button hover:bg-line/30',
        'outline' => 'border border-strong bg-white text-strong hover:bg-line/30',
    };
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->class($classes) }}>{{ $slot }}</a>
@else
    <button {{ $attributes->merge(['type' => 'button'])->class($classes) }}>{{ $slot }}</button>
@endif
