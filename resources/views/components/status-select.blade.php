@props(['name', 'label', 'options', 'value'])

{{-- Seletor colorido de status. Cada opção informa o texto e a classe de cor: ['label' => ..., 'color' => 'bg-warning']. --}}
@php($selected = request()->oldText($name, $value))

<div class="relative inline-block h-[35px] w-[177px]" x-data="{ value: @js($selected), colors: @js(collect($options)->map->color) }">
    <select
        name="{{ $name }}"
        aria-label="{{ $label }}"
        @error($name) aria-invalid="true" aria-describedby="{{ $name }}-error" @enderror
        x-model="value"
        :class="colors[value]"
        {{ $attributes->class('size-full appearance-none rounded-field pr-12 pl-[15px] text-[15px] text-white pointer-coarse:text-base outline-primary') }}
    >
        @foreach ($options as $key => $option)
            <option value="{{ $key }}" class="bg-white text-ink" @selected($selected === $key)>{{ $option['label'] }}</option>
        @endforeach
    </select>

    <span class="pointer-events-none absolute inset-y-2.5 right-[45px] w-px bg-white/60"></span>
    <x-icon.chevron-down class="pointer-events-none absolute top-1/2 right-[14px] h-[11px] w-[19px] -translate-y-1/2 text-white" preserveAspectRatio="none" />
</div>

@error($name)
    <p id="{{ $name }}-error" class="mt-2 text-sm text-error">{{ $message }}</p>
@enderror
