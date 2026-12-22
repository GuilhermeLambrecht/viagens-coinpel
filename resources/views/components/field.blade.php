@props(['name', 'label', 'size' => 'sm'])

{{--
    Rótulo, campo e mensagem de erro. Tamanhos do Figma: sm nas gavetas, modal nas janelas, lg nas páginas e login na entrada.
    No login o rótulo aparece dentro do campo, e o de fora fica só para leitores de tela.
--}}
<div {{ $attributes->class([
    'flex flex-col',
    'gap-[13px] text-sm leading-4' => $size === 'sm',
    'gap-2.5 text-sm leading-4' => $size === 'modal',
    'gap-[11px] leading-[19px]' => $size === 'lg',
    'gap-2' => $size === 'login',
]) }}>
    <label for="{{ $name }}" @class(['text-muted', 'sr-only' => $size === 'login'])>{{ $label }}:</label>

    {{ $slot }}

    @error($name)
        <p id="{{ $name }}-error" class="text-sm text-danger">{{ $message }}</p>
    @enderror
</div>
