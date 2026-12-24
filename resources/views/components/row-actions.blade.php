{{-- Botão "..." que abre as ações de um registro. --}}
<x-dropdown {{ $attributes->class('relative size-[31px]') }}>
    <x-slot:trigger>
        <button type="button" aria-label="Ações" x-bind="toggle">
            <x-icon.more class="size-[31px] text-ink" />
        </button>
    </x-slot:trigger>

    <x-slot:panel class="absolute top-full right-1 z-10 flex w-max min-w-[164px] flex-col gap-2.5">
        {{ $slot }}
    </x-slot:panel>
</x-dropdown>
