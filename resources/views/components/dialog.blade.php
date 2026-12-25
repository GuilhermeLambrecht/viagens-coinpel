@props(['id', 'title', 'fields' => null])

{{-- Janela que pede uma confirmação. Recebe o texto, em "actions" os dois botões e, se precisar de uma resposta, os campos em "fields". --}}
<dialog
    aria-labelledby="{{ $id }}-title"
    {{ $attributes->class('m-auto w-[455px] max-w-[calc(100%-32px)] rounded-field bg-white text-ink shadow-modal backdrop:bg-black/20') }}
    @click.self="$el.close()"
    @keydown.escape.stop
>
    <div class="p-[30px]">
        <h2 id="{{ $id }}-title" class="leading-[19px] font-medium">{{ $title }}</h2>
        <p class="mt-2 leading-[19px] break-words text-muted">{{ $slot }}</p>

        {{ $fields }}

        <div class="mt-[30px] grid grid-cols-[1fr_1fr] gap-[15px]">
            {{ $actions }}
        </div>
    </div>
</dialog>
