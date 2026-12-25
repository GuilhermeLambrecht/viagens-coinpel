@props(['trigger', 'panel'])

{{-- Painel que abre embaixo de um botão e fecha no Esc ou clicando fora. O botão, em "trigger", só precisa de x-bind="toggle". --}}
<div
    {{ $attributes }}
    x-data="{ open: false, toggle: { 'aria-haspopup': 'true', ':aria-expanded': 'open', '@click': 'open = ! open' } }"
    @click.outside="open = false"
    @keydown.escape.window="open = false"
>
    {{ $trigger }}

    {{-- Na última linha de uma lista, o painel abriria para fora da tela. O x-show só mostra o painel no próximo quadro. --}}
    <div x-show="open" x-cloak x-effect="open && requestAnimationFrame(() => $el.scrollIntoView({ block: 'nearest' }))" {{ $panel->attributes }}>
        {{ $panel }}
    </div>
</div>
