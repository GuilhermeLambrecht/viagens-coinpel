@props(['title', 'closeUrl', 'headerAction' => null])

{{-- Gaveta lateral. Fecha no X, no Esc ou clicando fora, sempre voltando para closeUrl. --}}
<div
    class="fixed inset-0 z-40"
    role="dialog"
    aria-modal="true"
    aria-labelledby="drawer-title"
    x-data="drawer({{ Js::from($closeUrl) }}, {{ Js::from(session()->hasOldInput()) }})"
    @input="hasChanges = true"
    @keydown.escape.window="closeOnEscape($event)"
>
    <a href="{{ $closeUrl }}" @click.prevent="close()" class="absolute inset-0" tabindex="-1" aria-hidden="true"></a>

    <section class="absolute inset-y-0 right-0 flex w-full flex-col bg-white shadow-drawer sm:w-[430px]">
        <header class="flex items-center justify-between px-[30px] pt-[30px] pb-2.5 text-icon-soft">
            <a href="{{ $closeUrl }}" aria-label="Fechar"><x-icon.close class="size-[21px]" /></a>
            <h2 id="drawer-title" class="text-xl leading-[23px] font-medium text-ink">{{ $title }}</h2>
            <div class="size-[21px]">{{ $headerAction }}</div>
        </header>

        {{ $slot }}
    </section>

    <x-dialog id="confirm-discard" title="Descartar o que foi digitado?" x-ref="discard">
        Os dados ainda não foram salvos e serão perdidos.

        <x-slot:actions>
            <x-button variant="outline" @click="$refs.discard.close()" autofocus>Continuar</x-button>
            <x-button :href="$closeUrl">Descartar</x-button>
        </x-slot:actions>
    </x-dialog>
</div>
