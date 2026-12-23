@props(['name', 'value', 'icon', 'checked' => false])

@php($field = rtrim($name, '[]'))

{{-- Botão que liga e desliga uma opção. É uma caixa de seleção, então funciona com o teclado e vai junto no formulário. --}}
<label {{ $attributes->class('flex h-[37px] w-full max-w-[175px] cursor-pointer items-center justify-center gap-2.5 rounded-field border border-line font-menu text-sm leading-4 text-muted outline-offset-2 outline-primary select-none has-checked:border-primary has-checked:text-primary has-focus-visible:outline-2 has-disabled:cursor-not-allowed has-disabled:opacity-50') }}>
    <input type="checkbox" name="{{ $name }}" value="{{ $value }}" class="peer sr-only" @error($field) aria-invalid="true" aria-describedby="{{ $field }}-error" @enderror @checked($checked)>
    <x-dynamic-component :component="$icon" class="shrink-0 text-strong peer-checked:text-primary" />
    {{ $slot }}
</label>
