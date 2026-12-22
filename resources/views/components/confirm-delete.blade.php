@props(['title'])

{{--
    Janela que confirma uma exclusão. Basta uma por página, e qualquer botão abre com:
    $dispatch('confirm-delete', { url: 'endereço que exclui', name: 'nome do registro' })
--}}
<dialog
    aria-labelledby="confirm-delete-title"
    class="m-auto w-[455px] max-w-[calc(100%-32px)] rounded-field bg-white text-ink shadow-modal backdrop:bg-black/20"
    x-data="{ url: '', name: '' }"
    @confirm-delete.window="url = $event.detail.url; name = $event.detail.name; $el.showModal()"
    @click.self="$el.close()"
    @keydown.escape.stop
>
    <form method="POST" :action="url" class="p-[30px]">
        @csrf
        @method('DELETE')

        <h2 id="confirm-delete-title" class="leading-[19px] font-medium">{{ $title }}</h2>
        <p class="mt-2 leading-[19px] break-words text-muted">O cadastro de <span class="text-ink" x-text="name"></span> será apagado de forma definitiva. Esta ação não pode ser desfeita.</p>

        <div class="mt-[30px] grid grid-cols-2 gap-[15px]">
            <x-button variant="outline" @click="$root.close()" autofocus>Cancelar</x-button>
            <x-button type="submit">Deletar</x-button>
        </div>
    </form>
</dialog>
