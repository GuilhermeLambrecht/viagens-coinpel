@php
    $name = auth()->user()->name;
@endphp

<x-dropdown {{ $attributes->class('relative min-w-0') }}>
    <x-slot:trigger>
        <button type="button" class="flex max-w-full items-start gap-[19px] text-left leading-[19px]" x-bind="toggle">
            <x-avatar :$name class="size-[51px] shrink-0" />

            <span class="min-w-0 pt-[5px]">
                <span class="block truncate font-bold lg:max-w-[260px]" title="{{ $name }}">{{ $name }}</span>
                <span class="mt-[3px] block text-muted">Administrador</span>
            </span>
        </button>
    </x-slot:trigger>

    <x-slot:panel class="absolute top-[61px] left-0 z-20 flex flex-col items-start gap-2.5">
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
    </x-slot:panel>
</x-dropdown>
