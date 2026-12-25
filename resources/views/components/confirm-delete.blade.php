@props(['title'])

{{--
    Janela que confirma uma exclusão. Basta uma por página, e qualquer botão abre com:
    $dispatch('confirm-delete', { url: 'endereço que exclui', name: 'nome do registro' })
--}}
<x-dialog
    id="confirm-delete"
    :$title
    x-data="{ url: '', name: '' }"
    @confirm-delete.window="url = $event.detail.url; name = $event.detail.name; $el.showModal()"
>
    O cadastro de <span class="text-ink" x-text="name"></span> será apagado de forma definitiva. Esta ação não pode ser desfeita.

    <x-slot:actions>
        <x-button variant="outline" @click="$el.closest('dialog').close()" autofocus>Cancelar</x-button>
        <form method="POST" :action="url" class="contents">
            @csrf
            @method('DELETE')
            <x-button type="submit" data-busy="Deletando…">Deletar</x-button>
        </form>
    </x-slot:actions>
</x-dialog>
