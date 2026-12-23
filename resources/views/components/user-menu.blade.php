@php
    $name = auth()->user()->name;
@endphp

<div {{ $attributes->class('relative') }} x-data="{ open: false }" @click.outside="open = false" @keydown.escape.window="open = false">
    <button type="button" class="flex items-start gap-[19px] text-left leading-[19px]" aria-haspopup="true" :aria-expanded="open" @click="open = ! open">
        <x-avatar :$name class="size-[51px]" />

        <span class="pt-[5px]">
            <span class="block font-bold">{{ $name }}</span>
            <span class="mt-[3px] block text-muted">Administrador</span>
        </span>
    </button>

    <div x-show="open" x-cloak class="absolute top-[61px] left-0 z-20 flex flex-col items-start gap-2.5">
        <x-floating-item :href="route('users.index')">
            <x-slot:icon><x-icon.user class="size-[27px]" /></x-slot:icon>
            Usuários
        </x-floating-item>

        <x-floating-item :href="route('activities.index')">
            <x-slot:icon><x-icon.history class="size-[23px]" /></x-slot:icon>
            Atividades
        </x-floating-item>

        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <x-floating-item type="submit">
                <x-slot:icon><x-icon.logout class="size-[27px]" /></x-slot:icon>
                Sair
            </x-floating-item>
        </form>
    </div>
</div>
