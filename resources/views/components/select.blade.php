@props(['name', 'label', 'options', 'value' => null, 'placeholder' => 'Selecione', 'size' => 'sm'])

<x-field :$name :$label :$size>
    <div class="relative">
        <select
            id="{{ $name }}"
            name="{{ $name }}"
            @error($name) aria-invalid="true" aria-describedby="{{ $name }}-error" @enderror
            {{ $attributes->class([
                'w-full appearance-none rounded-field border bg-white pr-16 outline-primary',
                'h-[37px] pl-[15px]' => $size === 'sm',
                'h-[45px] pl-[31px]' => $size === 'lg',
                'border-danger' => $errors->has($name),
                'border-line' => ! $errors->has($name),
            ]) }}
        >
            <option value="">{{ $placeholder }}</option>
            @foreach ($options as $key => $text)
                <option value="{{ $key }}" @selected((string) old($name, $value) === (string) $key)>{{ $text }}</option>
            @endforeach
        </select>

        <x-icon.chevron-down class="pointer-events-none absolute top-1/2 right-[28px] h-[11px] w-[30px] -translate-y-1/2 text-line" />
    </div>
</x-field>
