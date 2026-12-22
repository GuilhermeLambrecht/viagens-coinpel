@props(['name', 'src' => null])

@if ($src)
    <img src="{{ $src }}" alt="" {{ $attributes->class('rounded-full object-cover') }}>
@else
    <span aria-hidden="true" {{ $attributes->class('flex items-center justify-center rounded-full bg-primary text-xl text-white') }}>
        {{ Str::upper(Str::substr($name, 0, 1)) }}
    </span>
@endif
