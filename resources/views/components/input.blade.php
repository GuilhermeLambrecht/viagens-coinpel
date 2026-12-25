@props(['name', 'label', 'value' => null, 'type' => 'text', 'size' => 'sm'])

<x-field :$name :$label :$size>
    <input
        id="{{ $name }}"
        name="{{ $name }}"
        type="{{ $type }}"
        @if ($size === 'login') placeholder="{{ $label }}" @endif
        @if ($type !== 'password') value="{{ request()->oldText($name, $value) }}" @endif
        @error($name) aria-invalid="true" aria-describedby="{{ $name }}-error" @enderror
        {{ $attributes->class([
            'w-full rounded-field border border-line bg-white outline-primary placeholder:text-placeholder disabled:text-muted aria-invalid:border-danger',
            'h-[37px] px-[15px]' => in_array($size, ['sm', 'modal']),
            'h-[45px] px-[31px]' => $size === 'lg',
            'h-[45px] px-[19px] text-lg placeholder:font-light' => $size === 'login',
        ]) }}
    >
</x-field>
