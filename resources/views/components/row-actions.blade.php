{{-- Botão "..." que abre as ações de um registro. --}}
<div {{ $attributes->class('relative size-[31px]') }} x-data="{ open: false }" @click.outside="open = false" @keydown.escape.window="open = false">
    <button type="button" aria-label="Ações" aria-haspopup="true" :aria-expanded="open" @click="open = ! open">
        <x-icon.more class="size-[31px] text-ink" />
    </button>

    <div x-show="open" x-cloak class="absolute top-full right-1 z-10 flex w-max min-w-[164px] flex-col gap-2.5">
        {{ $slot }}
    </div>
</div>
