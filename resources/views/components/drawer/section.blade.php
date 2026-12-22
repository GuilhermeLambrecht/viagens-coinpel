@props(['id', 'title'])

{{-- Bloco de campos com título. O id permite abrir a gaveta já nesta parte, com #id no endereço. --}}
<section id="{{ $id }}" aria-labelledby="{{ $id }}-title" {{ $attributes->class('flex scroll-mt-5 flex-col gap-[30px]') }}>
    <h3 id="{{ $id }}-title" class="leading-[19px] font-medium">{{ $title }}</h3>

    {{ $slot }}
</section>
