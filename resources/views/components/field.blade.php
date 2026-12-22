@props(['name', 'label', 'size' => 'sm'])

{{-- Rótulo, campo e mensagem de erro. Tamanhos do Figma: sm nas gavetas, lg nas páginas. --}}
<div {{ $attributes->class(['flex flex-col', 'gap-[13px] text-sm leading-4' => $size === 'sm', 'gap-[11px] leading-[19px]' => $size === 'lg']) }}>
    <label for="{{ $name }}" class="text-muted">{{ $label }}:</label>

    {{ $slot }}

    @error($name)
        <p id="{{ $name }}-error" class="text-sm text-danger">{{ $message }}</p>
    @enderror
</div>
