@props(['trigger', 'panel'])

{{-- Painel que abre embaixo de um botão e fecha no Esc ou clicando fora. O botão, em "trigger", só precisa de x-bind="toggle". --}}
<div
    {{ $attributes }}
    x-data="{ open: false, toggle: { 'aria-haspopup': 'true', ':aria-expanded': 'open', '@click': 'open = ! open' } }"
    @click.outside="open = false"
    @keydown.escape.window="open = false"
>
    {{ $trigger }}

    <div x-show="open" x-cloak {{ $panel->attributes }}>
        {{ $panel }}
    </div>
</div>
