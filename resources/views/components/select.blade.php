@props(['name', 'label', 'options', 'value' => null, 'placeholder' => 'Selecione', 'size' => 'sm', 'compact' => false])

{{--
    Com :placeholder="false", a primeira opção já vem escolhida. O compact usa a seta pequena, para campos estreitos.
    Uma opção também pode ser um grupo: ['label' => ..., 'options' => [...]]. Com 'disabled' => true, ele aparece, mas não dá para escolher,
    e uma opção dele que já estava escolhida deixa de estar.
--}}

@php
    // Um campo desabilitado não é enviado, então mostra sempre o que está salvo.
    $selected = $attributes->get('disabled') ? (string) $value : request()->oldText($name, $value);
@endphp

<x-field :$name :$label :$size>
    <div class="relative">
        <select
            id="{{ $name }}"
            name="{{ $name }}"
            @error($name) aria-invalid="true" aria-describedby="{{ $name }}-error" @enderror
            {{ $attributes->class([
                'w-full appearance-none rounded-field border bg-white outline-primary disabled:text-muted',
                'pr-8' => $compact,
                'pr-16' => ! $compact,
                'h-[37px] pl-[15px]' => $size === 'sm',
                'h-[45px] pl-[31px]' => $size === 'lg',
                'border-danger' => $errors->has($name),
                'border-line' => ! $errors->has($name),
            ]) }}
        >
            @if ($placeholder !== false)
                <option value="">{{ $placeholder }}</option>
            @endif
            @foreach ($options as $key => $text)
                @if (is_array($text))
                    <optgroup label="{{ $text['label'] }}" @disabled($text['disabled'] ?? false)>
                        @foreach ($text['options'] as $groupKey => $groupText)
                            <option value="{{ $groupKey }}" @selected(! ($text['disabled'] ?? false) && $selected === (string) $groupKey)>{{ $groupText }}</option>
                        @endforeach
                    </optgroup>
                @else
                    <option value="{{ $key }}" @selected($selected === (string) $key)>{{ $text }}</option>
                @endif
            @endforeach
        </select>

        @if ($compact)
            <x-icon.chevron-down-small class="pointer-events-none absolute top-1/2 right-3 h-2 w-[13px] -translate-y-1/2 text-placeholder" />
        @else
            <x-icon.chevron-down class="pointer-events-none absolute top-1/2 right-[28px] h-[11px] w-[30px] -translate-y-1/2 text-line" />
        @endif
    </div>
</x-field>
