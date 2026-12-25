@props(['title', 'closeUrl', 'headerAction' => null])

{{-- Gaveta lateral. Fecha no X, no Esc ou clicando fora, sempre voltando para closeUrl. Só o X não pergunta se é para descartar o que foi digitado. --}}
<div
    class="fixed inset-0 z-40"
    role="dialog"
    aria-modal="true"
    aria-labelledby="drawer-title"
    x-data="drawer"
    @keydown.escape.window="closeOnEscape($event)"
>
    {{-- Sem o mousedown, o campo não perde o foco, e quem escolhe continuar segue digitando nele. --}}
    <a href="{{ $closeUrl }}" x-ref="outside" @mousedown.prevent class="absolute inset-0" tabindex="-1" aria-hidden="true"></a>

    <section class="absolute inset-y-0 right-0 flex w-full flex-col bg-white shadow-drawer sm:w-[430px]">
        <header class="flex items-center justify-between px-[30px] pt-[30px] pb-2.5 text-icon-soft">
            <a href="{{ $closeUrl }}" aria-label="Fechar" data-discard><x-icon.close class="size-[21px]" /></a>
            <h2 id="drawer-title" class="text-xl leading-[23px] font-medium text-ink">{{ $title }}</h2>
            <div class="size-[21px]">{{ $headerAction }}</div>
        </header>

        {{ $slot }}
    </section>
</div>
