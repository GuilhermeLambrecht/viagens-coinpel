@props(['id', 'title', 'submit', 'busy', 'method' => 'POST', 'fields' => null])

{{--
    Janela com um formulário curto. Recebe o texto e, em "fields", os campos. Basta uma por página, e qualquer botão abre com:
    $dispatch('open-window', { id: 'id da janela', url: 'endereço que recebe o envio', ... })
    O que mais vier no evento pode ser usado no texto e nos campos. A data e a multa são esquecidas ao fechar: se viessem iguais, o Alpine não preencheria o campo de novo.
--}}
<x-dialog
    :$id
    :$title
    x-data="{ id: '{{ $id }}', url: '', name: '', dueDate: '', lastDay: '', amount: '', price: '', fee: '' }"
    @open-window.window="if ($event.detail.id === id) { Object.assign($data, $event.detail); $refs.form.reset(); $el.showModal(); }"
    @close="dueDate = fee = ''"
>
    {{ $slot }}

    <x-slot:fields>
        <form id="{{ $id }}-form" x-ref="form" method="POST" :action="url" @class(['mt-5' => $fields])>
            @csrf
            @method($method)
            {{ $fields }}
        </form>
    </x-slot:fields>

    <x-slot:actions>
        <x-button variant="outline" @click="$root.close()" :autofocus="! $fields">Cancelar</x-button>
        <x-button type="submit" form="{{ $id }}-form" :data-busy="$busy">{{ $submit }}</x-button>
    </x-slot:actions>
</x-dialog>
