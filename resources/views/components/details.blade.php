@props(['title', 'editUrl'])

{{-- Bloco de dados para leitura, com um lápis que abre a edição. --}}
<section>
    <h3 class="flex items-center gap-[3px] leading-[19px] font-medium">
        {{ $title }}
        <a href="{{ $editUrl }}" aria-label="Editar {{ Str::lower($title) }}" class="-my-px text-icon-soft hover:text-ink"><x-icon.edit class="size-[21px]" /></a>
    </h3>

    <dl class="mt-[15px] flex flex-col gap-[15px] text-sm leading-4 text-muted">
        {{ $slot }}
    </dl>
</section>
